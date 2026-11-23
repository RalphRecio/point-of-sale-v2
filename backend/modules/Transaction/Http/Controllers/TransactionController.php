<?php

namespace Modules\Transaction\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\Datatables;
use App\Models\Product;
use Carbon\Carbon;
use App\Models\Sales;
use App\Models\SaleItem;

class TransactionController extends Controller
{
    public function index(Request $request): mixed
    {
        $total_sales = Sales::sum('total_amount'); // Define $total_sales for all cases

        if (auth()->user()->role !== 'admin') {
            $total_sales = Sales::where('user_id', auth()->id()) ->whereDate('sale_date', Carbon::today())->sum('total_amount'); // Update $total_sales for non-admin users
        }

        if ($request->ajax()) {
            $query = Sales::with(['saleItems.product', 'payments']);

            // Check if the user is not an admin
            if (auth()->user()->role !== 'admin') {
                $query->where('user_id', auth()->id()) // Filter transactions by the logged-in user's ID
                      ->whereDate('sale_date', Carbon::today()); // Filter transactions for today
            }

            if ($request->query('invoice_number')) {
                $query->where('invoice_number', '=', $request->query('invoice_number'));
            }

            if ($request->query('sale_date')) {
                list($startDate, $endDate) = array_map('trim', explode('-', $request->query('sale_date')));

                $startDate = Carbon::createFromFormat('m/d/Y', $startDate)->startOfDay();
                $endDate = Carbon::createFromFormat('m/d/Y', $endDate)->endOfDay();

                $query->whereBetween('sale_date', [$startDate, $endDate]);
            }

            if ($request->query('payment_method')) {
                $query->where('payment_method', '=', $request->query('payment_method'));
            }

            $data = $query->get();
        
            return Datatables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($p) {
                    $receiptUrl = url('/pos/receipt') . '/' . $p->id;

                    return '<button data-id="' . $p->id . '" class="bg-blue-500 text-white text-sm px-1 py-1 rounded view-items">
                               View items
                            </button>
                            <button data-id="' . $p->id . '" class="bg-gray-500 text-white text-sm px-2 py-1 rounded print-receipt">
                               Print Receipt
                            </button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        // Return the view with $total_sales for non-AJAX requests
        return view('transaction::index')->with([
            'total_sales' => $total_sales,
        ]);
    }

    public function viewItems($id) 
    {
        $item = SaleItem::with('product')->where('sale_id',$id)->get();
        
        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Product not found!'], 404);
        }

        return response()->json(['success' => true, 'data' => $item]);
    }
}
