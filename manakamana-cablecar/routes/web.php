<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GateController;
use App\Http\Controllers\VerifyController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Public ticket status page encoded in every QR code.
Route::get('/v/{payload}', VerifyController::class)
    ->where('payload', '[A-Za-z0-9\-]{1,40}')
    ->middleware('throttle:verify')
    ->name('verify');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Counter sales
    Route::middleware('can:sell-tickets')->group(function (): void {
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::get('/bookings/{booking}/print', [BookingController::class, 'print'])->name('bookings.print');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    });

    // Boarding gates
    Route::middleware('can:scan-tickets')->group(function (): void {
        Route::get('/gate', [GateController::class, 'index'])->name('gate.index');
        Route::post('/gate/scan', [GateController::class, 'scan'])->middleware('throttle:scan')->name('gate.scan');
    });

    // Supervisors
    Route::middleware('can:view-reports')->prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export', [ReportController::class, 'export'])->name('export');
    });

    // Administration
    Route::middleware('can:manage-settings')->prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);
        Route::post('categories/{category}/fares', [CategoryController::class, 'storeFare'])->name('categories.fares.store');
        Route::delete('categories/{category}/fares/{fare}', [CategoryController::class, 'destroyFare'])->name('categories.fares.destroy');
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('audit', AuditLogController::class)->name('audit');
    });
});
