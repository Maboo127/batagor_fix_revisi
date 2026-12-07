<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InternalModuleController;
use App\Http\Controllers\Auth\InternalAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Customer\CatalogController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\OrderController;

Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/menu', [CatalogController::class, 'index'])->name('menu.index');
Route::get('/menu/{slug}', [CatalogController::class, 'show'])->name('menu.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->middleware('throttle:30,1')->name('cart.store');
Route::patch('/cart/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{key}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/lacak-pesanan', [OrderController::class, 'trackForm'])->name('order.track.form');
Route::post('/lacak-pesanan', [OrderController::class, 'track'])->middleware('throttle:10,1')->name('order.track.submit');
Route::get('/order/{orderNumber}/payment', [OrderController::class, 'payment'])->name('order.payment');
Route::post('/order/{orderNumber}/payment/evidence', [OrderController::class, 'uploadEvidence'])->middleware('throttle:5,1')->name('order.payment.evidence');
Route::get('/order/{orderNumber}', [OrderController::class, 'show'])->name('order.show');
Route::get('/order/{orderNumber}/receipt', [OrderController::class, 'receipt'])->name('order.receipt');
Route::delete('/order/{orderNumber}/cancel', [OrderController::class, 'cancel'])->name('order.cancel');

Route::get('/admin/login', fn () => redirect()->route('owner.login'))->name('admin.login');
Route::post('/admin/login', fn () => redirect()->route('owner.login'));
Route::get('/owner/login', [InternalAuthController::class, 'showOwnerLogin'])->name('owner.login');
Route::post('/owner/login', [InternalAuthController::class, 'loginOwner'])->middleware('throttle:10,1')->name('owner.login.submit');
Route::post('/internal/logout', [InternalAuthController::class, 'logout'])->middleware('auth')->name('internal.logout');
Route::get('/internal/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('/internal/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/internal/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/internal/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');

Route::prefix('owner')->name('owner.')->middleware(['auth', 'role:owner'])->group(function (): void {
    Route::get('/dashboard', fn () => redirect()->route('owner.module', ['module' => 'orders']))->name('dashboard');
    Route::get('/modul/{module}', [InternalModuleController::class, 'owner'])->name('module');
    Route::patch('/orders/{order}/status', [InternalModuleController::class, 'updateOrder'])->name('orders.update');
    Route::delete('/orders/{order}', [InternalModuleController::class, 'destroyOrder'])->name('orders.destroy');
    Route::post('/orders/{order}/cash-paid', [InternalModuleController::class, 'markCashPaid'])->name('orders.cash-paid');
    Route::post('/payments/{payment}/verify', [InternalModuleController::class, 'verifyPayment'])->name('payments.verify');
    Route::get('/payments/{payment}/evidence', [InternalModuleController::class, 'paymentEvidence'])->name('payments.evidence');
    Route::post('/products', [InternalModuleController::class, 'storeProduct'])->name('products.store');
    Route::patch('/products/{product}', [InternalModuleController::class, 'updateProduct'])->name('products.update');
    Route::patch('/products/{product}/toggle', [InternalModuleController::class, 'toggleProduct'])->name('products.toggle');
    Route::post('/settings', [InternalModuleController::class, 'saveSettings'])->name('settings.save');
});
