<?php

namespace App\Actions;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Sales;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records one sale. Used by the web till and the API, so the money rules live in one place.
 */
final class CreateSale
{
    /**
     * @param  array  $data  Validated by StoreSaleRequest.
     */
    public function handle(User $cashier, array $data): Sales
    {
        // A tablet may send the same sale twice (lost reply, retry): saved once.
        if (isset($data['uuid']) && $existing = Sales::where('uuid', $data['uuid'])->first()) {
            return $existing;
        }

        // Prices and the total come from the database, never from the client.
        return DB::transaction(function () use ($cashier, $data) {
            $lines = [];
            $subtotal = 0;

            foreach ($data['products'] as $item) {
                $quantity = (int) $item['quantity'];
                $product = Product::lockForUpdate()->find($item['id']);

                if (!$product) {
                    throw ValidationException::withMessages(['products' => 'Product not found.']);
                }

                if ($quantity > $product->actual_quantity) {
                    throw ValidationException::withMessages([
                        'products' => "Not enough stock for {$product->name}: {$product->actual_quantity} left.",
                    ]);
                }

                $product->decrement('actual_quantity', $quantity);

                $lines[] = ['product_id' => $product->id, 'quantity' => $quantity, 'price' => $product->selling_price];
                $subtotal += round($quantity * $product->selling_price, 2);
            }

            $total = round($subtotal * (100 - ($data['discount'] ?? 0)) / 100, 2);

            if ($data['amount'] < $total) {
                throw ValidationException::withMessages(['amount' => 'The payment cannot be lower than the total amount.']);
            }

            $sale = new Sales();
            $sale->user_id = $cashier->id;
            $sale->customer = $data['customer'] ?? null;
            $sale->total_amount = $total;
            $sale->payment_method = $data['payment_method'];
            $sale->sale_date = now();
            $sale->uuid = $data['uuid'] ?? null;
            $sale->device_id = $data['device_id'] ?? null;
            $sale->synced_at = isset($data['uuid']) ? now() : null;
            $sale->save();

            // A tablet brings its own receipt number (T1-000123). Otherwise it is numbered from its
            // own id, so two tills can never get the same number.
            $sale->invoice_number = $data['invoice_number'] ?? str_pad($sale->id, 5, '0', STR_PAD_LEFT);
            $sale->save();

            $sale->saleItems()->createMany($lines);

            Payment::create([
                'sale_id' => $sale->id,
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'payment_date' => now(),
            ]);

            Audit::record('sale.created', "Sale {$sale->invoice_number}: " . count($lines) . " item(s), total {$total} ({$sale->payment_method}).",
                $sale, ['items' => $lines, 'discount' => $data['discount'] ?? 0, 'amount_paid' => $data['amount']], $cashier);

            return $sale;
        });
    }
}
