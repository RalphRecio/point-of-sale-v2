<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\Sales;

class DashboardController extends Controller
{
    private const LOW_STOCK = 10;
    private const CHART_DAYS = 14;

    public function __invoke()
    {
        $period = function ($start, $end = null) {
            $row = Sales::whereBetween('sale_date', [$start, $end ?? now()])
                ->selectRaw('COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS n')->first();

            return ['total' => round((float) $row->total, 2), 'count' => (int) $row->n];
        };
        $rows = fn ($query) => $query->get()->map(fn ($row) => [
            'name' => $row->name, 'total' => round((float) $row->total, 2), 'count' => (int) $row->n,
        ]);

        $byDay = Sales::where('sale_date', '>=', today()->subDays(self::CHART_DAYS - 1))
            ->selectRaw('DATE(sale_date) AS day, SUM(total_amount) AS total, COUNT(*) AS n')
            ->groupBy('day')->get()->keyBy('day');

        // Every day gets a row, so a day with no sales shows as an empty bar instead of going missing.
        $daily = collect(range(self::CHART_DAYS - 1, 0))->map(function ($daysAgo) use ($byDay) {
            $date = today()->subDays($daysAgo)->toDateString();

            return ['date' => $date, 'total' => round((float) ($byDay[$date]->total ?? 0), 2), 'count' => (int) ($byDay[$date]->n ?? 0)];
        });

        $columns = ['id', 'name', 'actual_quantity', 'selling_price', 'expiration_date'];

        return response()->json(['data' => [
            'sales' => [
                'today' => $period(today()),
                'yesterday' => $period(today()->subDay(), today()->subSecond()),
                'week' => $period(now()->startOfWeek()),
                'month' => $period(now()->startOfMonth()),
                'year' => $period(now()->startOfYear()),
            ],
            'daily' => $daily,
            'today_by_payment' => $rows(Sales::where('sale_date', '>=', today())
                ->selectRaw('payment_method AS name, SUM(total_amount) AS total, COUNT(*) AS n')
                ->groupBy('payment_method')->orderByDesc('total')),
            'today_by_cashier' => $rows(Sales::leftJoin('users', 'users.id', '=', 'sales.user_id')
                ->where('sale_date', '>=', today())
                ->selectRaw("COALESCE(users.name, 'Unknown') AS name, SUM(total_amount) AS total, COUNT(*) AS n")
                ->groupBy('users.id', 'users.name')->orderByDesc('total')),
            'top_products' => SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->join('products', 'products.id', '=', 'sale_items.product_id')
                ->where('sales.sale_date', '>=', now()->startOfMonth())
                ->selectRaw('products.name AS name, SUM(sale_items.quantity) AS quantity, SUM(sale_items.quantity * sale_items.price) AS total')
                ->groupBy('products.id', 'products.name')->orderByDesc('quantity')->limit(5)->get()
                ->map(fn ($row) => ['name' => $row->name, 'quantity' => (int) $row->quantity, 'total' => round((float) $row->total, 2)]),
            'attention' => [
                'expired_in_stock' => Product::where('expiration_date', '<', today())->where('actual_quantity', '>', 0)->count(),
                'out_of_stock' => Product::where('actual_quantity', '<=', 0)->count(),
                'low_stock' => Product::whereBetween('actual_quantity', [1, self::LOW_STOCK])->count(),
                'sales_to_review' => Sales::whereNotNull('review_note')->count(),
            ],
            'expiring_soon' => Product::whereBetween('expiration_date', [today(), now()->addDays(30)])
                ->orderBy('expiration_date')->get($columns),
            'low_stock' => Product::where('actual_quantity', '<=', self::LOW_STOCK)
                ->orderBy('actual_quantity')->get($columns),
        ]]);
    }
}
