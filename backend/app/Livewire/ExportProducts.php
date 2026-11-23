<?php

namespace App\Livewire;

use App\Exports\ProductExport;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class ExportProducts extends Component
{
    public $isExporting = false;

    public function export()
    {
        $this->isExporting = true;

        return response()->streamDownload(function () {
            echo Excel::raw(new ProductExport, \Maatwebsite\Excel\Excel::XLSX);
        }, 'products.xlsx');

        $this->isExporting = false;
    }

    public function render()
    {
        return view('livewire.export-products');
    }
}
