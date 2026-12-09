<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [CatalogController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('catalog.index');
Route::get('/products/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::view('/about', 'public.about')->name('about');
Route::view('/contact', 'public.contact')->name('contact');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('customer.register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:customer-register')
        ->name('customer.register.store');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('customer.login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:customer-login')
        ->name('customer.login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:customer-password-email')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:customer-password-reset')
        ->name('password.store');
});

Route::middleware(['auth', 'customer.active'])->group(function () {
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:customer-verification')
        ->name('verification.send');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.review');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders/{order}/confirmation', [OrderController::class, 'confirmation'])->name('orders.confirmation');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
});

Route::middleware(['auth', 'storefront.account.active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('customer.logout');

    Route::get('/account', [AccountController::class, 'index'])->name('account.index');

    Route::get('/account/profile', [ProfileController::class, 'edit'])->name('account.profile.edit');
    Route::patch('/account/profile', [ProfileController::class, 'update'])->name('account.profile.update');
    Route::patch('/account/password', [ProfileController::class, 'updatePassword'])->name('account.password.update');

    Route::get('/account/addresses', [AddressController::class, 'index'])->name('account.addresses.index');
    Route::get('/account/addresses/create', [AddressController::class, 'create'])->name('account.addresses.create');
    Route::post('/account/addresses', [AddressController::class, 'store'])->name('account.addresses.store');
    Route::get('/account/addresses/{address}/edit', [AddressController::class, 'edit'])->name('account.addresses.edit');
    Route::patch('/account/addresses/{address}', [AddressController::class, 'update'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AddressController::class, 'destroy'])->name('account.addresses.destroy');
    Route::patch('/account/addresses/{address}/default', [AddressController::class, 'makeDefault'])
        ->name('account.addresses.default');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])
        ->middleware('throttle:customer-cart')
        ->name('cart.items.store');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])
        ->middleware('throttle:customer-cart')
        ->name('cart.items.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])
        ->middleware('throttle:customer-cart')
        ->name('cart.items.destroy');
});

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
