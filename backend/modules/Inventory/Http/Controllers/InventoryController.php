<?php

namespace Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\Datatables;
use App\Models\Product;
use App\Support\Audit;
use App\Models\InventoryLog;
use Carbon\Carbon;
use App\Exports\ProductExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Classification;

class InventoryController extends Controller
{
    public function index(Request $request): mixed
    {

        if ($request->ajax()) {
            $query = Product::with('classification');
        
            if ($request->query('name')) {
                $query->where('name', '=', $request->query('name'));
            }

            if ($request->query('expiration_date')) {
                list($startDate, $endDate) = array_map('trim', explode('-', $request->query('expiration_date')));

                $startDate = Carbon::createFromFormat('m/d/Y', $startDate)->startOfDay();
                $endDate = Carbon::createFromFormat('m/d/Y', $endDate)->endOfDay();

                $query->whereBetween('expiration_date', [$startDate, $endDate]);
            }

            if ($request->query('barcode')) {
                $query->where('barcode', '=', $request->query('barcode'));
            }

            if ($request->query('selling_price')) {
                $query->where('selling_price', '=', $request->query('selling_price'));
            }
        
            if ($request->query('cost_price')) {
                $query->where('cost_price', '=', $request->query('cost_price'));
            }

            $data = $query->orderBy('id', 'desc')->get();
        
            return Datatables::of($data)
                ->addIndexColumn()
                ->editColumn('barcode', function ($p) {
                    return '<span class="font-bold">' . $p->barcode . '</span>';
                })
                ->addColumn('action', function ($p) {
                    return '<button data-id="' . $p->id . '" class="bg-red-500 text-white text-sm px-2 py-1 rounded delete-product">
                                Remove
                            </button>
                            <button data-id="' . $p->id . '" class="bg-blue-500 text-white text-sm px-2 py-1 rounded edit-product">
                                Edit
                            </button>
                            <button data-id="' . $p->id . '" class="bg-blue-500 text-white text-sm px-2 py-1 rounded add-stock">
                                Stock
                            </button>';
                })
           
                ->rawColumns(['action', 'barcode'])
                
                ->make(true);
        }
        
        
        return view('inventory::index');
    }

    public function store(Request $request)
    {
        $inventory = new Product();
        $inventory->name = $request->name;
        $inventory->description = $request->description;
        $inventory->cost_price = $request->cost_price;
        $inventory->selling_price = $request->selling_price;
        $inventory->stock_quantity = $request->stock_quantity;
        $inventory->actual_quantity = $request->stock_quantity;
        $inventory->barcode = $request->barcode;
        $inventory->expiration_date = Carbon::createFromFormat('Y-m-d', $request->expiration_date)->format('Y-m-d');
        $inventory->classification_id = $request->classification_id;
        $inventory->generic_name = $request->generic_name;
        $inventory->save();
        Audit::record('product.created', "Added product {$inventory->name} with {$inventory->actual_quantity} in stock.", $inventory, Audit::snapshot($inventory));
        
        return response()->json(['success' => true, 'message' => 'Item added successfully!']);
    }

    public function updateStock(Request $request)
    {
        $inventoryLog = new InventoryLog();
        $inventoryLog->product_id = $request->product_id;
        $inventoryLog->change_type = $request->change_type;
        $inventoryLog->quantity_changed = $request->quantity_changed;
        $inventoryLog->changed_at = Carbon::now();
        $inventoryLog->save();

        $product = Product::find($request->product_id);
        $before = $product->actual_quantity;

        if($request->change_type === 'return'){
            $product->actual_quantity -= $request->quantity_changed;
        }else{
            $product->actual_quantity += $request->quantity_changed;
        }
        
        $product->update();

        $verb = $request->change_type === 'return' ? 'Returned' : 'Restocked';
        Audit::record('stock.' . ($request->change_type === 'return' ? 'return' : 'restock'),
            "{$verb} {$request->quantity_changed} of {$product->name}: stock {$before} to {$product->actual_quantity}.",
            $product, ['actual_quantity' => [$before, $product->actual_quantity]]);

        return response()->json(['success' => true, 'message' => 'Item added successfully!']);
    }

    public function destroy($id)
    {
        $product = Product::find($id);
        
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product not found!'], 404);
        }

        try {
            $product->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(["success" => false, "message" => "Cannot delete: it has sales history."], 409);
        }
        Audit::record('product.deleted', "Deleted product {$product->name}.", $product, Audit::snapshot($product));
        return response()->json(['success' => true, 'message' => 'Product deleted successfully!']);
    }

    public function update(Request $request)
    {

        $product = Product::find($request->id);
        
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product not found!'], 404);
        }

        $before = $product->getOriginal();
        $product->update($request->all());
        if ($changes = Audit::diff($product, $before)) {
            Audit::record('product.updated', "Edited product {$product->name}.", $product, $changes);
        }
        return response()->json(['success' => true, 'message' => 'Product updated successfully!']);
    }

    public function exportProducts()
    {
        return Excel::download(new ProductExport, 'Products.xlsx');
    }

    public function fetchCategories()
    {
        $categories = Classification::all(); // Fetch only the category names
        return response()->json(['success' => true, 'data' => $categories]);
    }
}
