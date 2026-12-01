<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [CatalogController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('catalog.index');
Route::get('/products/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('login.store');
    });

    Route::middleware(['auth', 'role:administrator'])->group(function () {
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('products', ProductController::class)
            ->except('show')
            ->middleware('throttle:30,1');
        Route::get('/products/{product}/inventory', [InventoryController::class, 'show'])
            ->name('products.inventory.show');
        Route::post('/products/{product}/inventory/adjustments', [InventoryController::class, 'adjust'])
            ->middleware('throttle:30,1')
            ->name('products.inventory.adjustments.store');
        Route::post('/products/{product}/inventory/allocations', [InventoryController::class, 'allocate'])
            ->middleware('throttle:30,1')
            ->name('products.inventory.allocations.store');
        Route::delete('/products/{product}/images/{productImage}', [ProductImageController::class, 'destroy'])
            ->middleware('throttle:30,1')
            ->name('products.images.destroy');
        Route::post('/products/{product}/images/{productImage}/primary', [ProductImageController::class, 'makePrimary'])
            ->middleware('throttle:30,1')
            ->name('products.images.primary');
        Route::resource('categories', CategoryController::class)
            ->except('show')
            ->middleware('throttle:30,1');
    });
});
