<?php

namespace App\Actions;

use App\Models\Device;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sales;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Records a sale that already happened on a tablet with no connection.
 * The customer has paid and left, so it is never refused: anything odd is written to review_note for the admin.
 */
final class SyncOfflineSale
{
    public function handle(Device $device, array $data): Sales
    {
        // Sent twice (lost reply, retry) must still mean saved once.
        if ($existing = Sales::where('uuid', $data['uuid'])->first()) {
            return $existing;
        }

        return DB::transaction(function () use ($device, $data) {
            $notes = [];
            $lines = [];
            $subtotal = 0;

            foreach ($data['lines'] as $line) {
                $quantity = (int) $line['quantity'];
                $price = round((float) $line['price'], 2);
                $subtotal += round($quantity * $price, 2);

                $product = Product::lockForUpdate()->find($line['id']);

                if (!$product) {
                    $notes[] = "Product #{$line['id']} no longer exists ({$quantity} x {$price}).";
                    continue;
                }

                $product->decrement('actual_quantity', $quantity);

                if ($product->actual_quantity < 0) {
                    $notes[] = "Oversold {$product->name}: stock is now {$product->actual_quantity}.";
                }

                if (abs($price - (float) $product->selling_price) > 0.001) {
                    $notes[] = "{$product->name} sold at {$price}, current price is {$product->selling_price}.";
                }

                $lines[] = ['product_id' => $product->id, 'quantity' => $quantity, 'price' => $price];
            }

            $expected = round($subtotal * (100 - ($data['discount'] ?? 0)) / 100, 2);
            $total = round((float) $data['total'], 2);

            if (abs($expected - $total) > 0.01) {
                $notes[] = "Total charged {$total}, but the lines add up to {$expected}.";
            }

            $cashier = User::find($data['cashier_id']);

            if (!$cashier) {
                $notes[] = "Cashier #{$data['cashier_id']} no longer exists.";
                $cashier = User::where('role', 'admin')->orderBy('id')->firstOrFail();
            }

            $sale = new Sales();
            $sale->uuid = $data['uuid'];
            $sale->device_id = $device->id;
            $sale->user_id = $cashier->id;
            $sale->invoice_number = $data['invoice_number'];
            $sale->customer = $data['customer'] ?? null;
            $sale->total_amount = $total;
            $sale->payment_method = $data['payment_method'];
            $sale->sale_date = $data['sold_at'];
            $sale->synced_at = now();
            $sale->review_note = $notes ? implode(' ', $notes) : null;
            $sale->save();

            $sale->saleItems()->createMany($lines);

            Payment::create([
                'sale_id' => $sale->id,
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['sold_at'],
            ]);

            Audit::record('sale.synced', "Offline sale {$sale->invoice_number} from {$device->name}, sold {$data['sold_at']}: total {$total}."
                . ($sale->review_note ? ' Needs review.' : ''), $sale,
                ['items' => $lines, 'review_note' => $sale->review_note], $cashier);

            return $sale;
        });
    }
}
