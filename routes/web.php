<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\OrderActionController;
use App\Http\Controllers\ResourceController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/home', fn () => redirect()->route('dashboard'))->name('home');

    Route::post('/orders/{order}/status', [OrderActionController::class, 'status'])->name('orders.status');
    Route::post('/demo/seed', [DemoController::class, 'seed'])->name('demo.seed');
    Route::post('/demo/clear', [DemoController::class, 'clear'])->name('demo.clear');

    Route::get('/erp/{resource}/export', [ResourceController::class, 'export'])->name('erp.export');
    Route::post('/erp/{resource}/import', [ResourceController::class, 'import'])->name('erp.import');
    Route::get('/erp/{resource}', [ResourceController::class, 'index'])->name('erp.index');
    Route::get('/erp/{resource}/create', [ResourceController::class, 'create'])->name('erp.create');
    Route::post('/erp/{resource}', [ResourceController::class, 'store'])->name('erp.store');
    Route::get('/erp/{resource}/{id}/edit', [ResourceController::class, 'edit'])->whereNumber('id')->name('erp.edit');
    Route::put('/erp/{resource}/{id}', [ResourceController::class, 'update'])->whereNumber('id')->name('erp.update');
    Route::delete('/erp/{resource}/{id}', [ResourceController::class, 'destroy'])->whereNumber('id')->name('erp.destroy');
});
