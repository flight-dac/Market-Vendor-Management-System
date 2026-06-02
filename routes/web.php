<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\StallController;
use App\Http\Controllers\AllocationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\NotificationController;

// ============================================================
// Market Vendor Management System - Laravel Routes
// ============================================================
// These routes complement the existing standalone PHP pages.
// The existing pages handle rendering/views, while controllers
// handle form submissions and business logic.
// ============================================================

Route::get('/', function () {
    // Redirect to the standalone dashboard page.
    // With server.php router (dev), /dashboard.php resolves to the root file.
    // In production with Apache/Nginx, this route is typically not hit directly
    // since users access standalone PHP pages via their full paths.
    return redirect('/dashboard.php');
});

// ---- Auth Routes ----
Route::post('/auth/login', [LoginController::class, 'login'])->name('auth.login');
Route::get('/auth/logout', [LogoutController::class, 'logout'])->name('auth.logout');

// ---- API-like Routes (for AJAX / form submissions) ----
Route::prefix('/api')->group(function () {
    // Notifications
    Route::get('/notifications/count', [NotificationController::class, 'count']);
    Route::get('/notifications/list', [NotificationController::class, 'list']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);

    // Payments
    Route::get('/payments/get-allocations', [PaymentController::class, 'getVendorAllocationsAjax']);
});

// ---- Form Submission Routes ----
// These route POST/GET form submissions from the standalone PHP pages
// to the Laravel controllers for processing.

// Vendors
Route::post('/vendors/store', [VendorController::class, 'store'])->name('vendors.store');
Route::post('/vendors/update/{id}', [VendorController::class, 'update'])->name('vendors.update');
Route::get('/vendors/delete/{id}', [VendorController::class, 'destroy'])->name('vendors.delete');

// Stalls
Route::post('/stalls/store', [StallController::class, 'store'])->name('stalls.store');
Route::post('/stalls/update/{id}', [StallController::class, 'update'])->name('stalls.update');
Route::get('/stalls/delete/{id}', [StallController::class, 'destroy'])->name('stalls.delete');

// Allocations
Route::post('/allocations/store', [AllocationController::class, 'store'])->name('allocations.store');
Route::post('/allocations/transfer', [AllocationController::class, 'transfer'])->name('allocations.transfer');
Route::post('/allocations/cancel', [AllocationController::class, 'cancel'])->name('allocations.cancel');

// Payments
Route::post('/payments/store', [PaymentController::class, 'store'])->name('payments.store');

// Users
Route::post('/users/store', [UserController::class, 'store'])->name('users.store');
Route::post('/users/update/{id}', [UserController::class, 'update'])->name('users.update');
Route::get('/users/delete/{id}', [UserController::class, 'destroy'])->name('users.delete');

// Settings
Route::post('/settings/update-password', [SettingsController::class, 'updatePassword'])->name('settings.password');

// Reports
Route::get('/reports/vendors', [ReportController::class, 'vendors'])->name('reports.vendors');
Route::get('/reports/payments', [ReportController::class, 'payments'])->name('reports.payments');
Route::get('/reports/stalls', [ReportController::class, 'stalls'])->name('reports.stalls');
Route::get('/reports/allocations', [ReportController::class, 'allocations'])->name('reports.allocations');
Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');

// Search
Route::get('/search', [SearchController::class, 'search'])->name('search');
