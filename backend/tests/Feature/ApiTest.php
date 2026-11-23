<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sales;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create($attributes + [
            'name' => 'Test Syrup', 'cost_price' => 50, 'selling_price' => 100,
            'stock_quantity' => 5, 'actual_quantity' => 5,
        ]);
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_login_gives_a_token_that_works_and_logout_revokes_it(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);

        $token = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.role', 'user')->assertJsonMissingPath('user.password')->json('token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.id', $user->id);
        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_api_needs_a_login_and_cashiers_cannot_use_admin_modules(): void
    {
        $this->getJson('/api/v1/products/catalog')->assertStatus(401);

        $this->actingAsRole('user');
        $this->getJson('/api/v1/products/catalog')->assertOk();

        foreach (['dashboard', 'products', 'categories', 'users', 'products/export', 'sales/export'] as $path) {
            $this->getJson("/api/v1/{$path}")->assertStatus(403);
        }
        $this->postJson('/api/v1/users', [])->assertStatus(403);
    }

    public function test_sale_uses_server_prices_and_returns_the_receipt(): void
    {
        $cashier = $this->actingAsRole('user');
        $product = $this->product();

        $this->postJson('/api/v1/sales', [
            'products' => [['id' => $product->id, 'quantity' => 2, 'selling_price' => 0.01]],
            'discount' => 10, 'amount' => 200, 'payment_method' => 'cash', 'customer' => 'Ana',
        ])->assertCreated()
            ->assertJsonPath('data.total_amount', 180)
            ->assertJsonPath('data.subtotal', 200)
            ->assertJsonPath('data.change', 20)
            ->assertJsonPath('data.items.0.price', 100)
            ->assertJsonPath('data.cashier', $cashier->name);

        $this->assertSame(3, $product->fresh()->actual_quantity);
        $this->postJson('/api/v1/sales', ['products' => [['id' => $product->id, 'quantity' => 9]], 'amount' => 900, 'payment_method' => 'cash'])
            ->assertStatus(422);
        $this->assertSame(1, Sales::count());
    }

    public function test_cashier_sees_only_own_sales_and_admin_sees_all(): void
    {
        $product = $this->product();
        $sale = ['products' => [['id' => $product->id, 'quantity' => 1]], 'amount' => 100, 'payment_method' => 'cash'];

        $this->actingAsRole('user');
        $othersSale = $this->postJson('/api/v1/sales', $sale)->json('data.id');

        $this->actingAsRole('user');
        $this->postJson('/api/v1/sales', $sale)->assertCreated();
        $this->getJson('/api/v1/sales')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total_sales', 100);
        $this->getJson("/api/v1/sales/{$othersSale}")->assertStatus(403);

        $this->actingAsRole('admin');
        $this->getJson('/api/v1/sales')->assertJsonCount(2, 'data')->assertJsonPath('meta.total_sales', 200);
        $this->getJson("/api/v1/sales/{$othersSale}")->assertOk()->assertJsonCount(1, 'data.items');
    }

    public function test_scan_ignores_slashes_and_only_warns_about_expired_products(): void
    {
        $this->actingAsRole('user');
        $expired = $this->product(['barcode' => 'ADEFLO50MCG/250MCG', 'expiration_date' => '2020-01-01']);
        $this->product(['barcode' => 'EMPTY', 'stock_quantity' => 0, 'actual_quantity' => 0]);

        $this->getJson('/api/v1/products/scan?code=ADEFLO50MCG250MCG')->assertOk()
            ->assertJsonPath('data.id', $expired->id)
            ->assertJsonPath('warning', 'Warning: Test Syrup expired on 2020-01-01.');
        $this->getJson('/api/v1/products/scan?code=' . urlencode('ADEFLO50MCG/250MCG'))->assertOk();
        $this->getJson('/api/v1/products/scan?code=EMPTY')->assertStatus(422);
        $this->getJson('/api/v1/products/scan?code=NOPE')->assertStatus(404);

        // Warn only: the expired product can still be sold.
        $this->postJson('/api/v1/sales', ['products' => [['id' => $expired->id, 'quantity' => 1]], 'amount' => 100, 'payment_method' => 'cash'])
            ->assertCreated();
    }

    public function test_admin_manages_products_and_stock_with_validation(): void
    {
        $this->actingAsRole('admin');

        $this->postJson('/api/v1/products', ['name' => 'Bad', 'cost_price' => -1, 'selling_price' => -2, 'stock_quantity' => -3])
            ->assertStatus(422)->assertJsonValidationErrors(['cost_price', 'selling_price', 'stock_quantity']);

        // Decimal prices, no category and no expiry date are all fine.
        $id = $this->postJson('/api/v1/products', ['name' => "Kid's Syrup", 'cost_price' => 10.25, 'selling_price' => 15.50, 'stock_quantity' => 5])
            ->assertCreated()->json('data.id');

        $this->putJson("/api/v1/products/{$id}", ['name' => 'Renamed', 'cost_price' => 10, 'selling_price' => 16, 'actual_quantity' => 999])->assertOk();
        $this->assertSame(5, Product::find($id)->actual_quantity);

        $this->postJson("/api/v1/products/{$id}/stock", ['change_type' => 'restock', 'quantity' => -100])->assertStatus(422);
        $this->postJson("/api/v1/products/{$id}/stock", ['change_type' => 'return', 'quantity' => 6])->assertStatus(422);
        $this->postJson("/api/v1/products/{$id}/stock", ['change_type' => 'restock', 'quantity' => 10])->assertOk()->assertJsonPath('data.actual_quantity', 15);
        $this->postJson("/api/v1/products/{$id}/stock", ['change_type' => 'return', 'quantity' => 3])->assertOk()->assertJsonPath('data.actual_quantity', 12);
        $this->assertDatabaseCount('inventory_log', 2);

        $this->getJson('/api/v1/products?search=renamed')->assertOk()->assertJsonPath('total', 1);

        $this->postJson('/api/v1/sales', ['products' => [['id' => $id, 'quantity' => 1]], 'amount' => 16, 'payment_method' => 'gcash'])->assertCreated();
        $this->deleteJson("/api/v1/products/{$id}")->assertStatus(409);
    }

    public function test_admin_manages_users_without_seeing_passwords(): void
    {
        $admin = $this->actingAsRole('admin');

        $this->postJson('/api/v1/users', ['name' => 'X', 'email' => 'not-an-email', 'role' => 'superadmin', 'password' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors(['email', 'role', 'password']);

        $id = $this->postJson('/api/v1/users', ['name' => 'Cashier', 'email' => 'c@example.test', 'role' => 'user', 'password' => 'secret-pin'])
            ->assertCreated()->json('data.id');
        $this->postJson('/api/v1/users', ['name' => 'Dup', 'email' => 'c@example.test', 'role' => 'user', 'password' => 'secret-pin'])->assertStatus(422);

        $hash = User::find($id)->password;
        $this->putJson("/api/v1/users/{$id}", ['name' => 'Renamed', 'email' => 'c@example.test', 'role' => 'admin'])->assertOk();
        $this->assertSame($hash, User::find($id)->password);

        $this->getJson('/api/v1/users')->assertOk()->assertJsonMissingPath('data.0.password');
        $this->deleteJson("/api/v1/users/{$admin->id}")->assertStatus(409);
        $this->deleteJson("/api/v1/users/{$id}")->assertOk();
    }

    public function test_admin_manages_categories_and_reads_the_dashboard(): void
    {
        $this->actingAsRole('admin');

        $this->postJson('/api/v1/categories', ['description' => '', 'color' => 'red'])->assertStatus(422);
        $id = $this->postJson('/api/v1/categories', ['description' => "Kid's Medicine", 'color' => '#FF69B4'])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/categories/{$id}", ['description' => 'Kids', 'color' => '#000000'])->assertOk();

        $product = $this->product(['classification_id' => $id, 'expiration_date' => now()->addDays(5)->toDateString()]);
        $this->postJson('/api/v1/sales', ['products' => [['id' => $product->id, 'quantity' => 1]], 'amount' => 100, 'payment_method' => 'cash']);

        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.sales.today', ['total' => 100, 'count' => 1])
            ->assertJsonPath('data.sales.yesterday.count', 0)
            ->assertJsonCount(14, 'data.daily')
            ->assertJsonPath('data.daily.13', ['date' => now()->toDateString(), 'total' => 100, 'count' => 1])
            ->assertJsonPath('data.today_by_payment.0', ['name' => 'cash', 'total' => 100, 'count' => 1])
            ->assertJsonPath('data.today_by_cashier.0.count', 1)
            ->assertJsonPath('data.top_products.0', ['name' => $product->name, 'quantity' => 1, 'total' => 100])
            ->assertJsonPath('data.attention.low_stock', 1)
            ->assertJsonPath('data.attention.out_of_stock', 0)
            ->assertJsonCount(1, 'data.expiring_soon')
            ->assertJsonCount(1, 'data.low_stock');

        $this->deleteJson("/api/v1/categories/{$id}")->assertOk();
        $this->assertNull($product->fresh()->classification_id);
    }
}
