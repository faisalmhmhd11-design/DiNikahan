<?php

use App\Http\Controllers\Customer\AuthController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\PageController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Vendor\BookingApprovalController;
use App\Http\Controllers\Vendor\DashboardController;
use App\Http\Controllers\Vendor\PackageAvailabilityController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/packages', [PageController::class, 'packages'])->name('packages.index');
Route::get('/packages/{package:slug}', [PageController::class, 'package'])->name('packages.show');
Route::get('/gallery', [PageController::class, 'gallery'])->name('gallery');
Route::get('/availability', [PageController::class, 'availability'])->name('availability');

Route::get('/about', [PageController::class, 'staticPage'])->defaults('page', 'about')->name('about');
Route::get('/faq', [PageController::class, 'staticPage'])->defaults('page', 'faq')->name('faq');
Route::get('/contact', [PageController::class, 'staticPage'])->defaults('page', 'contact')->name('contact');
Route::get('/cancellation-policy', [PageController::class, 'staticPage'])->defaults('page', 'cancellation')->name('cancellation-policy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'forgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/account', [AuthController::class, 'editAccount'])->name('account.edit');
    Route::put('/account', [AuthController::class, 'updateAccount'])->name('account.update');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->middleware('throttle:10,1')->name('cart.items.store');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::post('/cart/submit', [CartController::class, 'submit'])->middleware('throttle:5,1')->name('cart.submit');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    Route::get('/bookings/{booking}/payment', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/bookings/{booking}/payment/start', [PaymentController::class, 'start'])->middleware('throttle:5,1')->name('payments.start');
    Route::post('/bookings/{booking}/payment', [PaymentController::class, 'upload'])->middleware('throttle:5,1')->name('payments.upload');
    Route::get('/bookings/{booking}/payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');
});

Route::prefix('vendor')
    ->name('vendor.')
    ->middleware(['auth', 'role:vendor'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::patch('/packages/{package}/availability', [PackageAvailabilityController::class, 'update'])
            ->name('packages.availability.update');
        Route::post('/bookings/{booking}/approve', [BookingApprovalController::class, 'approve'])->name('bookings.approve');
        Route::post('/bookings/{booking}/reject', [BookingApprovalController::class, 'reject'])->name('bookings.reject');
    });
