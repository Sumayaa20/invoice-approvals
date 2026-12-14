<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

require __DIR__.'/settings.php';

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

    Route::put('versions/{version}', [InvoiceController::class, 'update'])->name('versions.update');
    Route::post('versions/{version}/submit', [InvoiceController::class, 'submit'])->name('versions.submit');
    Route::post('versions/{version}/approve', [InvoiceController::class, 'approve'])->name('versions.approve');
    Route::post('versions/{version}/return', [InvoiceController::class, 'returnVersion'])->name('versions.return');
    Route::post('versions/{version}/revise', [InvoiceController::class, 'revise'])->name('versions.revise');
});
