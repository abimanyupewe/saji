<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiningTableController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('branches', BranchController::class)->except(['show', 'destroy']);
    Route::resource('users', UserController::class)->except(['show', 'destroy']);

    Route::scopeBindings()->group(function () {
        Route::resource('branches.categories', CategoryController::class)
            ->except(['show']);

        Route::resource('branches.products', ProductController::class)
            ->except(['show', 'destroy']);

        Route::resource('branches.tables', DiningTableController::class)
            ->parameters(['tables' => 'diningTable'])
            ->except(['show', 'destroy']);
    });

    Route::get('pos', [PosController::class, 'index'])->name('pos.index');

    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::post('branches/{branch}/transactions', [TransactionController::class, 'store'])->name('transactions.store');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
});

require __DIR__.'/settings.php';
