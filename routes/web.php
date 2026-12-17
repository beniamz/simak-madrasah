<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\ReceiptController;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $school = null;
    try {
        if (Schema::hasTable('school_settings')) {
            $school = SchoolSetting::current();
        }
    } catch (Throwable) {
        $school = null;
    }

    return view('welcome', compact('school'));
})->name('home');

Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [PortalAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [PortalAuthController::class, 'login'])
            ->middleware('throttle:login')
            ->name('login.submit');
    });

    Route::middleware(['auth', 'active', 'guardian'])->group(function (): void {
        Route::get('/', [PortalDashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');
    });
});

Route::middleware(['auth', 'active'])->prefix('payments')->name('payments.')->group(function (): void {
    Route::get('/{payment}/receipt', [ReceiptController::class, 'show'])->name('receipt.show');
    Route::get('/{payment}/receipt/pdf', [ReceiptController::class, 'downloadPdf'])->name('receipt.pdf');
});

Route::middleware(['auth', 'active'])
    ->get('/attachments/{attachment}', [AttachmentController::class, 'show'])
    ->name('attachments.show');
