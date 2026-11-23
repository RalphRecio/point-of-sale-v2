<?php

namespace App\Livewire;

use App\Exports\TransactioExport;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class ExportTranscations extends Component
{

    public $isExporting = false;

    public function export()
    {
        abort_unless(auth()->user()?->role === "admin", 403);

        $this->isExporting = true;

        return response()->streamDownload(function () {
            echo Excel::raw(new TransactioExport, \Maatwebsite\Excel\Excel::XLSX);
        }, 'transactions.xlsx');

        $this->isExporting = false;
    }

    public function render()
    {
        return view('livewire.export-transcations');
    }
}
