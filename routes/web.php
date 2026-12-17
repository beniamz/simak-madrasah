<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\PortalChildController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalInvoiceController;
use App\Http\Controllers\Portal\PortalNotificationController;
use App\Http\Controllers\Portal\PortalPaymentController;
use App\Http\Controllers\Portal\PortalProfileController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportExportController;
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
        Route::get('/children', [PortalChildController::class, 'index'])->name('children.index');
        Route::get('/invoices', [PortalInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [PortalInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/payments', [PortalPaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{payment}', [PortalPaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/receipt', [ReceiptController::class, 'show'])->name('payments.receipt');
        Route::get('/payments/{payment}/receipt/pdf', [ReceiptController::class, 'downloadPdf'])->name('payments.receipt.pdf');
        Route::get('/notifications', [PortalNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [PortalNotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [PortalNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::get('/profile', [PortalProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [PortalProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [PortalProfileController::class, 'updatePassword'])->name('profile.password');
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

Route::middleware(['auth', 'active'])->prefix('admin/reports')->name('admin.reports.')->group(function (): void {
    Route::get('/{type}/print', [ReportExportController::class, 'print'])->name('print');
    Route::get('/{type}/pdf', [ReportExportController::class, 'pdf'])->name('pdf');
    Route::get('/{type}/excel', [ReportExportController::class, 'excel'])->name('excel');
});

Route::middleware(['auth', 'active'])
    ->get('/admin/backups/{backup}/download', [BackupController::class, 'download'])
    ->name('admin.backups.download');
