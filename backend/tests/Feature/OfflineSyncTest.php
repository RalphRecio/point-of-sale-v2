<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sales;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    private array $device;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $uuid = (string) Str::uuid();
        $key = $this->postJson('/api/v1/devices/register', ['uuid' => $uuid])->assertOk()->assertJsonPath('data.prefix', 'T1')->json('data.key');
        $this->device = ['X-Device-Uuid' => $uuid, 'X-Device-Key' => $key];
        $this->app['auth']->forgetGuards();
    }

    private function product(int $stock = 5): Product
    {
        return Product::create(['name' => 'Test Syrup', 'cost_price' => 50, 'selling_price' => 100, 'stock_quantity' => $stock, 'actual_quantity' => $stock]);
    }

    private function sale(Product $product, User $cashier, array $overrides = []): array
    {
        return $overrides + [
            'uuid' => (string) Str::uuid(), 'invoice_number' => 'T1-000001', 'cashier_id' => $cashier->id,
            'sold_at' => '2026-11-19 09:15:00', 'payment_method' => 'cash', 'discount' => 0, 'amount' => 200, 'total' => 200,
            'lines' => [['id' => $product->id, 'quantity' => 2, 'price' => 100]],
        ];
    }

    public function test_only_a_registered_tablet_can_sync(): void
    {
        $this->getJson('/api/v1/device/bootstrap')->assertStatus(401);
        $this->getJson('/api/v1/device/bootstrap', ['X-Device-Key' => 'wrong'] + $this->device)->assertStatus(401);
        $this->getJson('/api/v1/device/bootstrap', $this->device)->assertOk()->assertJsonStructure(['data' => ['products', 'cashiers']]);
    }

    public function test_offline_sale_is_saved_once_with_the_tablets_number_and_time(): void
    {
        $product = $this->product();
        $sale = $this->sale($product, User::factory()->create());

        $this->postJson('/api/v1/device/sales', ['sales' => [$sale], 'pending' => 0], $this->device)->assertOk()->assertJsonPath('data.0.review_note', null);
        $this->postJson('/api/v1/device/sales', ['sales' => [$sale]], $this->device)->assertOk(); // retry

        $this->assertSame(1, Sales::count());
        $saved = Sales::with('payments', 'saleItems')->first();
        $this->assertSame('T1-000001', $saved->invoice_number);
        $this->assertSame('2026-11-19 09:15:00', (string) $saved->sale_date);
        $this->assertEquals(200, $saved->payments->amount);
        $this->assertSame(3, $product->fresh()->actual_quantity);
    }

    public function test_offline_sale_is_never_refused_but_is_flagged_for_review(): void
    {
        $product = $this->product(1);
        $sale = $this->sale($product, User::factory()->create(), ['lines' => [['id' => $product->id, 'quantity' => 2, 'price' => 90]], 'total' => 180]);

        $note = $this->postJson('/api/v1/device/sales', ['sales' => [$sale]], $this->device)->assertOk()->json('data.0.review_note');

        $this->assertStringContainsString('Oversold Test Syrup: stock is now -1.', $note);
        $this->assertStringContainsString('sold at 90, current price is 100', $note);
        $this->assertEquals(180, Sales::first()->total_amount);
        $this->assertEquals(90, Sales::first()->saleItems->first()->price);
    }

    public function test_online_tablet_sale_is_strict_and_keeps_the_tablet_number(): void
    {
        $product = $this->product(1);
        $cashier = User::factory()->create();

        $this->postJson('/api/v1/device/sales', ['strict' => true, 'sales' => [$this->sale($product, $cashier)]], $this->device)->assertStatus(422);
        $this->assertSame(0, Sales::count());

        // An out-of-date price on the tablet is refused too.
        $stale = $this->sale($product, $cashier, ['lines' => [['id' => $product->id, 'quantity' => 1, 'price' => 1]], 'amount' => 100, 'total' => 1]);
        $this->postJson('/api/v1/device/sales', ['strict' => true, 'sales' => [$stale]], $this->device)->assertStatus(422);
        $this->assertSame(0, Sales::count());

        $sale = $this->sale($product, $cashier, ['lines' => [['id' => $product->id, 'quantity' => 1, 'price' => 100]], 'amount' => 100, 'total' => 100]);
        $this->postJson('/api/v1/device/sales', ['strict' => true, 'sales' => [$sale]], $this->device)->assertOk();

        $this->assertSame('T1-000001', Sales::first()->invoice_number);
        $this->assertEquals(100, Sales::first()->total_amount);
    }

    public function test_cashier_pin_is_set_by_admin_and_checked_for_login(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->postJson('/api/v1/users', ['name' => 'C', 'email' => 'c@example.test', 'role' => 'user', 'password' => 'secret-1', 'pin' => '12'])->assertStatus(422);
        $id = $this->postJson('/api/v1/users', ['name' => 'C', 'email' => 'c@example.test', 'role' => 'user', 'password' => 'secret-1', 'pin' => '4321'])
            ->assertCreated()->assertJsonMissingPath('data.pin_hash')->json('data.id');
        $this->getJson('/api/v1/users')->assertJsonFragment(['id' => $id, 'has_pin' => true]);
        $this->app['auth']->forgetGuards();

        $cashier = collect($this->getJson('/api/v1/device/bootstrap', $this->device)->json('data.cashiers'))->firstWhere('id', $id);
        $this->assertSame(hash('sha256', $cashier['pin_salt'] . '4321'), $cashier['pin_hash']);

        $this->postJson('/api/v1/device/pin-login', ['user_id' => $id, 'pin' => '0000'], $this->device)->assertStatus(422);
        $token = $this->postJson('/api/v1/device/pin-login', ['user_id' => $id, 'pin' => '4321'], $this->device)->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/v1/me')->assertJsonPath('user.id', $id);
    }
}
