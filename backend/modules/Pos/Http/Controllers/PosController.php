<?php

namespace Modules\Pos\Http\Controllers;

use App\Actions\CreateSale;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Models\Sales;

class PosController extends Controller
{
    public function index(){
        $products = Product::take(1000)->get();
        return view('pos::index', compact('products'));
    }

    public function barcode($barcode)
    {
        // Several batches can share one barcode: sell the earliest-expiring batch that is sellable.
        // Slashes are ignored on both sides: a "/" in the web address breaks the lookup.
        $batches = Product::whereRaw("REPLACE(barcode, '/', '') = ?", [str_replace('/', '', $barcode)])
            ->orderBy('expiration_date')->get();

        if ($batches->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Product not found!'], 400);
        }

        $inStock = $batches->where('actual_quantity', '>', 0);

        if ($inStock->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Product is out of stock!'], 400);
        }

        $product = $inStock->first(fn ($p) => !$p->expiration_date || $p->expiration_date > now());

        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product has expired!'], 400);
        }

        $quantity = $product->actual_quantity;
        if ($quantity <= 20) {
            return response()->json(['success' => true,'data' => $product , 'message' => 'Warning: Product stock is low!, '.$quantity.' remaining']);
        }

        $expiration = $product->expiration_date;
        if ($expiration && $expiration <= now()->addMonth()) {
            return response()->json(['success' => true,'data' => $product ,'message' => 'Warning: Product is expiring soon!, expire on '.$expiration]);
        }
    
        return response()->json(['success' => true, 'data' => $product]);
    }


    public function store(StoreSaleRequest $request, CreateSale $createSale)
    {
        $sales = $createSale->handle($request->user(), $request->validated());

        return response()->json(['success' => true, 'sales_id' => $sales->id , 'message' => 'Transaction completed successfully!']);
    }

    public function printReceipt($saleId)
    {

        $sale = Sales::with(['saleItems.product', 'payments'])->find($saleId);

        if (!$sale) {
            return response()->json(['success' => false, 'message' => 'Sale not found!'], 404);
        }

        return view('pos::receipt', compact('sale'));

    }

    public function find($search)
    {
        $search = str_replace('/', '', $search);

        $product = Product::whereRaw("REPLACE(barcode, '/', '') = ?", [$search])
                    ->orWhereRaw("REPLACE(name, '/', '') LIKE ?", ["%{$search}%"])
                    ->get();
                    
        return response()->json(['success' => true, 'data' => $product]);
    }

}
