<?php

namespace Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\Datatables;
use App\Models\Sales;
use App\Models\Product;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): mixed
    {

        // Define date ranges
        $today = Carbon::today();
        $startOfWeek = Carbon::now()->startOfWeek();
        $startOfMonth = Carbon::now()->startOfMonth();
        $startOfYear = Carbon::now()->startOfYear();

        // Get sales data
        $salesData = [
            'today_sales' => Sales::whereDate('sale_date', $today)->sum('total_amount'),
            'weekly_sales' => Sales::whereBetween('sale_date', [$startOfWeek, Carbon::now()])->sum('total_amount'),
            'monthly_sales' => Sales::whereBetween('sale_date', [$startOfMonth, Carbon::now()])->sum('total_amount'),
            'yearly_sales' => Sales::whereBetween('sale_date', [$startOfYear, Carbon::now()])->sum('total_amount'),
        ];


        // Define date ranges
        $today = Carbon::today();
        $nearExpiryDate = Carbon::now()->addDays(30); // Expiring within 30 days
        $lowStockThreshold = 10; // Define low stock level

        // Get expiring products
        $expiringProducts = Product::whereBetween('expiration_date', [$today, $nearExpiryDate])->orderBy('expiration_date', 'asc')->get();
                           
        // Get low-stock products
        $lowStockProducts = Product::where('actual_quantity', '<=', $lowStockThreshold)->orderBy('actual_quantity', 'asc')->get();


        return view('dashboard::index', compact('salesData', 'expiringProducts', 'lowStockProducts'));

    }
}
