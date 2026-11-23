<?php

use Illuminate\Support\Facades\Route;
use Modules\Classification\Http\Controllers\ClassificationController;

// Route::get('/inventory', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('inventory');

Route::middleware(['auth','role:admin'])->group(function () {
    Route::get('category',[ClassificationController::class,'index'])->name('category.index');
    Route::post('/category/add', [ClassificationController::class, 'store'])->name('category.store');
    Route::delete('/category/delete/{id}', [ClassificationController::class, 'destroy'])->name('category.destroy');
    Route::put('/category/update/{id}', [ClassificationController::class, 'update'])->name('category.update');
});