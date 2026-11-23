<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sales;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosSaleTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $stock): Product
    {
        return Product::create([
            'name' => 'Test Syrup', 'cost_price' => 50, 'selling_price' => 100,
            'stock_quantity' => $stock, 'actual_quantity' => $stock,
        ]);
    }

    public function test_sale_uses_server_prices_and_reduces_stock(): void
    {
        $product = $this->product(5);

        $response = $this->actingAs(User::factory()->create())->postJson('/pos/store', [
            // The browser lies about the price and the total; both must be ignored.
            'products' => [['id' => $product->id, 'quantity' => 2, 'selling_price' => 0.01]],
            'total' => 0.02,
            'discount' => 10,
            'amount' => 200,
            'payment_method' => 'cash',
        ])->assertOk();

        $sale = Sales::with('saleItems', 'payments')->findOrFail($response->json('sales_id'));

        $this->assertEquals(180.00, $sale->total_amount);
        $this->assertEquals(100.00, $sale->saleItems->first()->price);
        $this->assertEquals(200.00, $sale->payments->amount);
        $this->assertSame(str_pad($sale->id, 5, '0', STR_PAD_LEFT), $sale->invoice_number);
        $this->assertSame(3, $product->fresh()->actual_quantity);
    }

    public function test_overselling_and_underpaying_save_nothing(): void
    {
        $product = $this->product(1);
        $user = User::factory()->create();
        $sale = ['products' => [['id' => $product->id, 'quantity' => 1]], 'amount' => 100, 'payment_method' => 'cash'];

        $this->actingAs($user)->postJson('/pos/store', ['products' => [['id' => $product->id, 'quantity' => 2]]] + $sale)->assertStatus(422);
        $this->actingAs($user)->postJson('/pos/store', ['amount' => 99] + $sale)->assertStatus(422);

        $this->assertSame(0, Sales::count());
        $this->assertSame(1, $product->fresh()->actual_quantity);
    }

    public function test_barcode_with_a_slash_can_be_scanned(): void
    {
        $product = $this->product(5);
        $product->update(['barcode' => 'ADEFLO50MCG/250MCG', 'name' => 'Asmalin 1mg/ml']);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/pos/barcode/ADEFLO50MCG250MCG')->assertOk()->assertJsonPath('data.id', $product->id);
        $this->actingAs($user)->getJson('/pos/find/1mgml')->assertOk()->assertJsonPath('data.0.id', $product->id);
        $this->actingAs($user)->getJson('/pos/barcode/NOPE')->assertStatus(400);
    }
}
