<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateSale;
use App\Actions\SyncOfflineSale;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Product;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeviceController extends Controller
{
    /** Admin: the tablets, when each last synced and how many sales it still holds. */
    public function index()
    {
        return response()->json(['data' => Device::orderBy('id')->get()]);
    }

    /** Admin logs in once on a tablet; the tablet gets its receipt prefix and its sync key. */
    public function register(Request $request)
    {
        $data = $request->validate(['uuid' => 'required|uuid', 'name' => 'nullable|string|max:100']);
        $key = Str::random(48);

        $device = Device::firstOrNew(['uuid' => $data['uuid']]);
        $device->fill(['name' => $data['name'] ?? 'Tablet', 'key_hash' => hash('sha256', $key), 'is_active' => true])->save();

        if (!$device->prefix) {
            $device->update(['prefix' => 'T' . $device->id, 'name' => $data['name'] ?? 'Tablet T' . $device->id]);
        }

        Audit::record('device.registered', "Registered tablet {$device->name} ({$device->prefix}).", $device);

        return response()->json(['data' => ['prefix' => $device->prefix, 'key' => $key, 'name' => $device->name]]);
    }

    /** Everything a tablet needs to keep selling with no connection. */
    public function bootstrap()
    {
        return response()->json(['data' => [
            'products' => Product::orderBy('id')->get([
                'id', 'name', 'description', 'generic_name', 'barcode', 'selling_price',
                'actual_quantity', 'expiration_date', 'classification_id',
            ]),
            // Only cashiers with a PIN can log in offline. The tablet gets a salted hash, never the PIN.
            'cashiers' => User::whereNotNull('pin_hash')->orderBy('name')->get()
                ->map(fn (User $user) => $user->only('id', 'name', 'role', 'pin_salt', 'pin_hash')),
        ]]);
    }

    /** PIN login while the server is reachable: gives the cashier a normal token. */
    public function pinLogin(Request $request)
    {
        $data = $request->validate(['user_id' => 'required|integer', 'pin' => 'required|string|max:10']);
        $user = User::find($data['user_id']);

        if (!$user || !$user->pin_hash || !hash_equals($user->pin_hash, hash('sha256', $user->pin_salt . $data['pin']))) {
            Audit::record('login.failed', 'Wrong PIN for ' . ($user?->name ?? "user #{$data['user_id']}") . '.', $user, null, $user);
            throw ValidationException::withMessages(['pin' => 'Wrong PIN.']);
        }

        Audit::record('login', "{$user->name} logged in with PIN.", $user, null, $user);

        return response()->json([
            'token' => $user->createToken($request->attributes->get('device')->name)->plainTextToken,
            'user' => $user->only('id', 'name', 'email', 'role'),
        ]);
    }

    /**
     * Sales made on the tablet.
     * strict: the tablet is online and the sale is happening now, so stock and prices are enforced and it can be refused.
     * otherwise: the sale already happened offline and is always accepted.
     */
    public function sales(Request $request, CreateSale $createSale, SyncOfflineSale $syncOfflineSale)
    {
        $data = $request->validate([
            'strict' => 'nullable|boolean',
            'pending' => 'nullable|integer|min:0',
            'sales' => 'present|array|max:200',
            'sales.*.uuid' => 'required|uuid',
            'sales.*.invoice_number' => 'required|string|max:30',
            'sales.*.cashier_id' => 'required|integer',
            'sales.*.sold_at' => 'required|date',
            'sales.*.customer' => 'nullable|string|max:255',
            'sales.*.payment_method' => 'required|in:cash,gcash,maya',
            'sales.*.discount' => 'nullable|numeric|min:0|max:100',
            'sales.*.amount' => 'required|numeric|min:0',
            'sales.*.total' => 'required|numeric|min:0',
            'sales.*.lines' => 'required|array|min:1',
            'sales.*.lines.*.id' => 'required|integer',
            'sales.*.lines.*.quantity' => 'required|integer|min:1',
            'sales.*.lines.*.price' => 'required|numeric|min:0',
        ]);

        $device = $request->attributes->get('device');
        $results = [];

        foreach ($data['sales'] as $sale) {
            if ($data['strict'] ?? false) {
                $cashier = User::find($sale['cashier_id']) ?? throw ValidationException::withMessages(['sales' => 'Cashier not found.']);

                // The receipt is printed from the tablet's prices, so they must match the server's.
                foreach ($sale['lines'] as $line) {
                    $product = Product::find($line['id']);
                    if ($product && abs((float) $line['price'] - (float) $product->selling_price) > 0.001) {
                        throw ValidationException::withMessages([
                            'sales' => "The price of {$product->name} changed to {$product->selling_price}. Add it to the cart again.",
                        ]);
                    }
                }
                $saved = $createSale->handle($cashier, [
                    'products' => $sale['lines'],
                    'discount' => $sale['discount'] ?? 0,
                    'amount' => $sale['amount'],
                    'payment_method' => $sale['payment_method'],
                    'customer' => $sale['customer'] ?? null,
                    'uuid' => $sale['uuid'],
                    'invoice_number' => $sale['invoice_number'],
                    'device_id' => $device->id,
                ]);
            } else {
                $saved = $syncOfflineSale->handle($device, $sale);
            }

            $results[] = ['uuid' => $sale['uuid'], 'id' => $saved->id, 'review_note' => $saved->review_note];
        }

        $device->update(['pending_sales' => $data['pending'] ?? 0]);

        return response()->json(['data' => $results]);
    }
}
