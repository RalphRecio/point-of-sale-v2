<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateSale;
use App\Exports\TransactioExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Models\Sales;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'invoice_number' => 'nullable|string|max:50',
            'payment_method' => 'nullable|in:cash,gcash,maya',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Sales::query();

        // Cashiers see only their own sales for today, as on the web.
        if ($request->user()->role !== 'admin') {
            $query->where('user_id', $request->user()->id)->whereDate('sale_date', today());
        }

        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q->where('invoice_number', 'like', "%{$search}%")
                ->orWhere('customer', 'like', "%{$search}%"));
        }

        foreach (['invoice_number', 'payment_method'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('sale_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('sale_date', '<=', $filters['date_to']);
        }

        $totalSales = (clone $query)->sum('total_amount');

        $page = $query->with('payments', 'user:id,name')->latest('id')->paginate($filters['per_page'] ?? 10);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Sales $sale) => $this->present($sale)),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'total_sales' => round((float) $totalSales, 2),
            ],
        ]);
    }

    public function store(StoreSaleRequest $request, CreateSale $createSale)
    {
        $sale = $createSale->handle($request->user(), $request->validated());

        return response()->json([
            'data' => $this->present($sale->load('saleItems.product', 'payments', 'user:id,name'), true),
            'message' => 'Transaction completed successfully!',
        ], 201);
    }

    public function show(Request $request, Sales $sale)
    {
        abort_if($request->user()->role !== 'admin' && $sale->user_id !== $request->user()->id, 403);

        return response()->json(['data' => $this->present($sale->load('saleItems.product', 'payments', 'user:id,name'), true)]);
    }

    public function export()
    {
        return Excel::download(new TransactioExport, 'transactions.xlsx');
    }

    /** One shape for lists, the items dialog and the receipt. */
    private function present(Sales $sale, bool $withItems = false): array
    {
        $paid = (float) ($sale->payments->amount ?? 0);

        $data = [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'customer' => $sale->customer,
            'cashier' => $sale->user?->name,
            'total_amount' => (float) $sale->total_amount,
            'amount_paid' => $paid,
            'change' => round($paid - (float) $sale->total_amount, 2),
            'payment_method' => $sale->payment_method,
            'sale_date' => (string) $sale->sale_date,
            // Set when an offline sale synced with something for the admin to check.
            'review_note' => $sale->review_note,
        ];

        if ($withItems) {
            $data['items'] = $sale->saleItems->map(fn ($item) => [
                'product_id' => $item->product_id,
                'name' => $item->product?->name,
                'quantity' => $item->quantity,
                'price' => (float) $item->price,
                'subtotal' => round($item->quantity * (float) $item->price, 2),
            ]);
            $data['subtotal'] = round($data['items']->sum('subtotal'), 2);
        }

        return $data;
    }
}
