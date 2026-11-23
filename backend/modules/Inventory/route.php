<?php

use Illuminate\Support\Facades\Route;
use Modules\Inventory\Http\Controllers\InventoryController;
// Route::get('/inventory', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('inventory');

Route::middleware(['auth','role:admin'])->group(function () {
    Route::get('inventory',[InventoryController::class,'index'])->name('inventory.index');
    Route::post('/inventory/add', [InventoryController::class, 'store'])->name('inventory.store');
    Route::post('/inventory/updateStock', [InventoryController::class, 'updateStock'])->name('inventory.updateStock');
    Route::delete('/inventory/delete/{id}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
    Route::put('/inventory/update', [InventoryController::class, 'update'])->name('inventory.update');
    Route::get('/inventory/export', [InventoryController::class, 'exportProducts'])->name('inventory.export');

    Route::get('/inventory/categories', [InventoryController::class, 'fetchCategories'])->name('categories.index');
    
});