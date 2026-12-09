<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:admin,staff,member'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/courts', [CourtController::class, 'index'])->name('courts.index');
    Route::get('/schedule', [BookingController::class, 'schedule'])->name('schedule');
    Route::get('/bookings/price-preview', [BookingController::class, 'simulatePrice'])
        ->name('bookings.price-preview');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])
        ->middleware('role:admin,staff')
        ->name('bookings.status');

    Route::get('/bookings/{booking}/payments/create', [PaymentController::class, 'create'])
        ->name('payments.create');
    Route::post('/bookings/{booking}/payments', [PaymentController::class, 'store'])
        ->name('payments.store');
    Route::get('/bookings/{booking}/invoice', [PaymentController::class, 'invoice'])
        ->name('payments.invoice');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::patch('/payments/{payment}/verify', [PaymentController::class, 'verify'])
        ->middleware('role:admin,staff')
        ->name('payments.verify');

    Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
    Route::middleware('role:admin,staff')->group(function (): void {
        Route::get('/courts/create', [CourtController::class, 'create'])->name('courts.create');
        Route::post('/courts', [CourtController::class, 'store'])->name('courts.store');
        Route::get('/courts/{court}/edit', [CourtController::class, 'edit'])->name('courts.edit');
        Route::put('/courts/{court}', [CourtController::class, 'update'])->name('courts.update');
        Route::delete('/courts/{court}', [CourtController::class, 'destroy'])->name('courts.destroy');

        Route::get('/memberships/create', [MembershipController::class, 'create'])
            ->name('memberships.create');
        Route::post('/memberships', [MembershipController::class, 'store'])
            ->name('memberships.store');
        Route::get('/memberships/{membership}/edit', [MembershipController::class, 'edit'])
            ->name('memberships.edit');
        Route::put('/memberships/{membership}', [MembershipController::class, 'update'])
            ->name('memberships.update');
        Route::delete('/memberships/{membership}', [MembershipController::class, 'destroy'])
            ->name('memberships.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    });
});
