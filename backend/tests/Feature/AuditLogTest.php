<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        return Product::create(['name' => 'Test Syrup', 'cost_price' => 50, 'selling_price' => 100, 'stock_quantity' => 5, 'actual_quantity' => 5]);
    }

    public function test_logins_and_failed_logins_are_recorded(): void
    {
        $user = User::factory()->create(['role' => 'user', 'name' => 'Ana']);

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/v1/login', ['email' => 'nobody@example.com', 'password' => 'x'])->assertStatus(422);
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertOk();

        $this->assertSame(['login.failed', 'login.failed', 'login'], AuditLog::orderBy('id')->pluck('action')->all());
        $this->assertSame('Ana', AuditLog::where('action', 'login')->value('user_name'));
        $this->assertNull(AuditLog::where('details->email', 'nobody@example.com')->value('user_id'));
    }

    public function test_adding_editing_and_deleting_are_recorded_with_old_and_new_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Boss']);
        Sanctum::actingAs($admin);
        $product = $this->product();

        $this->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Test Syrup', 'cost_price' => 50, 'selling_price' => 120,
        ])->assertOk();
        $this->postJson("/api/v1/products/{$product->id}/stock", ['change_type' => 'restock', 'quantity' => 10])->assertOk();
        $this->postJson('/api/v1/categories', ['description' => 'Syrups', 'color' => '#0000FF'])->assertCreated();
        $this->deleteJson("/api/v1/products/{$product->id}")->assertOk();

        $edit = AuditLog::where('action', 'product.updated')->sole();
        $this->assertSame('Boss', $edit->user_name);
        $this->assertSame($product->id, $edit->subject_id);
        $this->assertEquals(['100.00', '120.00'], $edit->details['selling_price']);
        $this->assertArrayNotHasKey('name', $edit->details, 'unchanged fields are left out');

        $this->assertEquals([5, 15], AuditLog::where('action', 'stock.restock')->sole()->details['actual_quantity']);
        $this->assertSame(1, AuditLog::where('action', 'category.created')->count());
        $this->assertStringContainsString('Test Syrup', AuditLog::where('action', 'product.deleted')->sole()->description);
    }

    public function test_an_edit_that_changes_nothing_is_not_recorded(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $product = $this->product();

        $this->putJson("/api/v1/products/{$product->id}", ['name' => 'Test Syrup', 'cost_price' => 50, 'selling_price' => 100])->assertOk();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_passwords_and_pins_never_reach_the_trail(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $cashier = User::factory()->create(['role' => 'user']);

        $this->putJson("/api/v1/users/{$cashier->id}", [
            'name' => $cashier->name, 'email' => $cashier->email, 'role' => 'user', 'password' => 'secret99', 'pin' => '1234',
        ])->assertOk();
        $this->postJson('/api/v1/users', ['name' => 'New', 'email' => 'new@example.com', 'role' => 'user', 'password' => 'secret99'])->assertCreated();

        $edit = AuditLog::where('action', 'user.updated')->sole();
        $this->assertSame(['changed', 'changed'], $edit->details['password']);
        $this->assertSame(['changed', 'changed'], $edit->details['pin_hash']);

        $everything = AuditLog::all()->toJson();
        $this->assertStringNotContainsString('secret99', $everything);
        $this->assertStringNotContainsString('$2y$', $everything, 'no password hash');
        $this->assertStringNotContainsString('1234', $everything);
    }

    public function test_sales_are_recorded(): void
    {
        $cashier = User::factory()->create(['role' => 'user', 'name' => 'Cashier Ana']);
        Sanctum::actingAs($cashier);
        $product = $this->product();

        $this->postJson('/api/v1/sales', [
            'products' => [['id' => $product->id, 'quantity' => 2]], 'amount' => 200, 'payment_method' => 'cash',
        ])->assertCreated();

        $entry = AuditLog::where('action', 'sale.created')->sole();
        $this->assertSame('Cashier Ana', $entry->user_name);
        $this->assertStringContainsString('total 200', $entry->description);
    }

    public function test_only_admins_can_read_the_trail_and_it_filters(): void
    {
        $cashier = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($cashier);
        $this->getJson('/api/v1/audit-logs')->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        AuditLog::create(['action' => 'login', 'description' => 'Ana logged in.', 'user_name' => 'Ana']);
        AuditLog::create(['action' => 'login.failed', 'description' => 'Failed login for x@example.com.']);
        AuditLog::create(['action' => 'product.updated', 'description' => 'Edited product Biogesic.', 'user_name' => 'Boss']);

        $this->getJson('/api/v1/audit-logs')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.action', 'product.updated')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/v1/audit-logs?type=login')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/audit-logs?search=Biogesic')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/audit-logs?search=Boss')->assertOk()->assertJsonCount(1, 'data');
    }
}
