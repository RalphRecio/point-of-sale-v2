<?php

namespace App\Http\Controllers\Api;

use App\Exports\ProductExport;
use App\Http\Controllers\Controller;
use App\Models\InventoryLog;
use App\Models\Product;
use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    /** Everything the till needs to show the product grid and to keep an offline copy. */
    public function catalog()
    {
        return response()->json(['data' => Product::orderBy('id')->get([
            'id', 'name', 'description', 'generic_name', 'barcode', 'selling_price',
            'actual_quantity', 'expiration_date', 'classification_id', 'updated_at',
        ])]);
    }

    /** Barcode scan. Several batches can share one barcode; slashes are ignored on both sides. */
    public function scan(Request $request)
    {
        $code = str_replace('/', '', $request->validate(['code' => 'required|string|max:100'])['code']);

        $batches = Product::whereRaw("REPLACE(barcode, '/', '') = ?", [$code])->orderBy('expiration_date')->get();

        if ($batches->isEmpty()) {
            return response()->json(['message' => 'Product not found!'], 404);
        }

        $inStock = $batches->where('actual_quantity', '>', 0);

        if ($inStock->isEmpty()) {
            return response()->json(['message' => 'Product is out of stock!'], 422);
        }

        // Earliest-expiring batch that is still good; an expired one is sold only with a warning.
        $product = $inStock->first(fn (Product $p) => !$p->isExpired()) ?? $inStock->first();

        $warning = match (true) {
            $product->isExpired() => "Warning: {$product->name} expired on {$product->expiration_date}.",
            $product->actual_quantity <= 20 => "Warning: Product stock is low!, {$product->actual_quantity} remaining",
            $product->expiration_date && $product->expiration_date <= now()->addMonth()->toDateString() => "Warning: Product is expiring soon!, expire on {$product->expiration_date}",
            default => null,
        };

        return response()->json(['data' => $product, 'warning' => $warning]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'name' => 'nullable|string|max:255',
            'barcode' => 'nullable|string|max:100',
            'selling_price' => 'nullable|numeric',
            'cost_price' => 'nullable|numeric',
            'expiration_from' => 'nullable|date',
            'expiration_to' => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Product::with('classification:id,description,color')->latest('id');

        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('generic_name', 'like', "%{$search}%")
                ->orWhere('barcode', 'like', "%{$search}%"));
        }

        foreach (['name', 'barcode', 'selling_price', 'cost_price'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['expiration_from'])) {
            $query->whereDate('expiration_date', '>=', $filters['expiration_from']);
        }

        if (isset($filters['expiration_to'])) {
            $query->whereDate('expiration_date', '<=', $filters['expiration_to']);
        }

        return $query->paginate($filters['per_page'] ?? 10);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, ['stock_quantity' => 'required|integer|min:0']);

        $product = Product::create($data + ['actual_quantity' => $data['stock_quantity']]);
        Audit::record('product.created', "Added product {$product->name} with {$product->actual_quantity} in stock.", $product, Audit::snapshot($product));

        return response()->json(['data' => $product, 'message' => 'Product Added Successfully!'], 201);
    }

    public function update(Request $request, Product $product)
    {
        // Stock is changed only through the stock endpoint, so every change is logged.
        $before = $product->getOriginal();
        $product->update($this->validated($request));

        if ($changes = Audit::diff($product, $before)) {
            Audit::record('product.updated', "Edited product {$product->name}.", $product, $changes);
        }

        return response()->json(['data' => $product, 'message' => 'Product Updated Successfully!']);
    }

    public function destroy(Product $product)
    {
        try {
            $product->delete();
        } catch (QueryException $e) {
            return response()->json(['message' => 'Cannot delete: it has sales history.'], 409);
        }

        Audit::record('product.deleted', "Deleted product {$product->name}.", $product, Audit::snapshot($product));

        return response()->json(['message' => 'Product deleted successfully!']);
    }

    public function adjustStock(Request $request, Product $product)
    {
        $data = $request->validate([
            'change_type' => 'required|in:restock,return',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = DB::transaction(function () use ($product, $data) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $before = $product->actual_quantity;

            if ($data['change_type'] === 'return' && $data['quantity'] > $product->actual_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot return more than the {$product->actual_quantity} in stock.",
                ]);
            }

            $data['change_type'] === 'return'
                ? $product->decrement('actual_quantity', $data['quantity'])
                : $product->increment('actual_quantity', $data['quantity']);

            InventoryLog::create([
                'product_id' => $product->id,
                'change_type' => $data['change_type'],
                'quantity_changed' => $data['quantity'],
                'changed_at' => now(),
            ]);

            $verb = $data['change_type'] === 'return' ? 'Returned' : 'Restocked';
            Audit::record("stock.{$data['change_type']}", "{$verb} {$data['quantity']} of {$product->name}: stock {$before} to {$product->actual_quantity}.",
                $product, ['actual_quantity' => [$before, $product->actual_quantity]]);

            return $product;
        });

        return response()->json(['data' => $product, 'message' => 'Stock Updated!']);
    }

    public function export()
    {
        return Excel::download(new ProductExport, 'Products.xlsx');
    }

    private function validated(Request $request, array $extraRules = []): array
    {
        return $request->validate($extraRules + [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'generic_name' => 'nullable|string|max:255',
            'expiration_date' => 'nullable|date',
            'classification_id' => 'nullable|integer|exists:classification,id',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'barcode' => 'nullable|string|max:50',
        ]);
    }
}
