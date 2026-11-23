<?php

namespace App\Exports;

use App\Models\SaleItem;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TransactioExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection()
    {
        return SaleItem::with(['sales','product'])->get(); // Kukunin lahat ng users
    }

    public function map($saleItem): array
    {
        return [
            $saleItem->id,
            $saleItem->sales->invoice_number,
            $saleItem->product->name ?? '',
            $saleItem->product->selling_price ?? '',
            $saleItem->subtotal ?? '',
            $saleItem->quantity ?? '',
            $saleItem->created_at->toDateString(),
        ];
    }

    // This function defines the headings of the columns
    public function headings(): array
    {
        return [
            'ID',
            'Invoice Number',
            'Product Name',
            'Product Price',
            'Sub Total',
            'Quantity',
            'Created At',
        ];
    }
}
