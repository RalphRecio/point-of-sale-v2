<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ProductExport implements FromCollection, WithHeadings
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Product::select('id', 'name', 'cost_price', 'selling_price', 'stock_quantity', 'actual_quantity', 'barcode', 'expiration_date')->get(); // Kukunin lahat ng users
    }

    public function headings(): array
    {
        return [
            "ID",
            "Product Name",
            "Cost Price",
            "Selling Price",
            "Stock Quantity",
            "Actual Quantity",
            "Barcode",
            "Exp. Date",
        ];
    }
}
