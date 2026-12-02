<?php

use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

// Image Routes
Route::get('/image/product/{id}', [ImageController::class, 'product'])->name('image.product');
Route::get('/image/category/{id}', [ImageController::class, 'category'])->name('image.category');
Route::get('/image/khqr', [ImageController::class, 'khqr'])->name('image.khqr');
Route::get('/image/receipt/{id}', [ImageController::class, 'receipt'])->name('image.receipt')->middleware('auth');

// Storefront Routes
Route::get('/', [ShopController::class, 'index'])->name('home');
Route::get('/shop', [ShopController::class, 'shop'])->name('shop');
Route::get('/product/{id}', [ShopController::class, 'showProduct'])->name('product.show');
Route::get('/category', [ShopController::class, 'category'])->name('category');
Route::get('/category/{id}', [ShopController::class, 'showCategory'])->name('category.show');

// Telegram Webhook
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])->name('telegram.webhook');

// Authentication Routes
Route::get('auth/google', [GoogleController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register')->middleware('guest');
Route::post('/register', [AuthController::class, 'register'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Authenticated Customer Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ShopController::class, 'profile'])->name('profile');
    Route::post('/profile/update', [ShopController::class, 'updateProfile'])->name('profile.update');

    Route::get('/orders', [ShopController::class, 'orders'])->name('orders.index');
    Route::get('/orders/{orderNumber}', [ShopController::class, 'showOrder'])->name('orders.show');

    Route::get('/wishlist', [ShopController::class, 'wishlist'])->name('wishlist.index');
    Route::post('/wishlist/toggle', [ShopController::class, 'toggleWishlist'])->name('wishlist.toggle');

    Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
    Route::post('/cart/add', [ShopController::class, 'addToCart'])->name('cart.add');
    Route::post('/cart/update', [ShopController::class, 'updateCart'])->name('cart.update');
    Route::post('/cart/remove', [ShopController::class, 'removeFromCart'])->name('cart.remove');

    Route::post('/checkout', [ShopController::class, 'checkout'])->name('checkout');
    Route::get('/success', [ShopController::class, 'success'])->name('success');
    Route::post('/checkout/stripe', [ShopController::class, 'checkoutStripe'])->name('checkout.stripe');
    Route::get('/checkout/stripe/success', [ShopController::class, 'stripeSuccess'])->name('checkout.stripe.success');
    Route::get('/checkout/stripe/cancel', [ShopController::class, 'stripeCancel'])->name('checkout.stripe.cancel');
});

// Admin Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::resource('categories', AdminCategoryController::class);
    Route::resource('products', AdminProductController::class);

    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');

    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::get('/reports/print', [AdminController::class, 'printReport'])->name('reports.print');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings/update-khqr', [AdminController::class, 'updateKhqr'])->name('settings.updateKhqr');
});
