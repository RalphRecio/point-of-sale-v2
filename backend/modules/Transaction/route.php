<?php

use Illuminate\Support\Facades\Route;
use Modules\Transaction\Http\Controllers\TransactionController;

Route::middleware(['auth'])->group(function () {
    Route::get('transaction',[TransactionController::class,'index'])->name('transaction.index');
    Route::get('transaction/view/{id}',[TransactionController::class,'viewItems'])->name('transaction.viewItems');
});