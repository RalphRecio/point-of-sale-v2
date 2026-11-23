<?php

use Illuminate\Support\Facades\Route;
use Modules\Users\Http\Controllers\UserController;

// Route::get('/inventory', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('inventory');

Route::middleware(['auth','role:admin'])->group(function () {
    Route::get('user',[UserController::class,'index'])->name('user.index');
    Route::post('/user/add', [UserController::class, 'store'])->name('user.store');
    Route::delete('/user/delete/{id}', [UserController::class, 'destroy'])->name('user.destroy');
    Route::put('/user/update/{id}', [UserController::class, 'update'])->name('user.update');
});