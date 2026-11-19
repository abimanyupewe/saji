<?php

use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::post('branches/{branch}/transactions', [TransactionController::class, 'store'])->name('transactions.store');
});

require __DIR__.'/settings.php';
