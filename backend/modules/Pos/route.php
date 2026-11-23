<?php

use Illuminate\Support\Facades\Route;
use Modules\Pos\Http\Controllers\PosController;


Route::middleware('auth')->group(function () {
    Route::get('pos',[PosController::class,'index'])->name('pos.index');
    Route::get('pos/barcode/{barcode}',[PosController::class,'barcode'])->name('pos.barcode');
    Route::post('pos/store',[PosController::class,'store'])->name('pos.store');
    Route::get('pos/find/{search}',[PosController::class,'find'])->name('pos.find');
    Route::get('pos/receipt/{saleId}',[PosController::class,'printReceipt'])->name('pos.printReceipt');
});