<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ConsumerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

// Guest routes - Home page
Route::get('/', [HomeController::class, 'index']);



// LARAVEL BREEZE 
// Consumer routes - Dashboard section
Route::get('/dashboard', [ConsumerController::class, 'dashboard'])
    ->middleware(['auth', 'verified', 'role:consumer'])
    ->name('dashboard');

// Consumer routes - Food Listings section
Route::get('/food-listings/{foodListing}/reserve', [ConsumerController::class, 'showReservationConfirmation'])
    ->middleware(['auth', 'verified', 'role:consumer'])
    ->name('consumer.reservations.confirm');
// Consumer routes - Store reservation
Route::post('/food-listings/{foodListing}/reserve', [ConsumerController::class, 'storeReservation'])
    ->middleware(['auth', 'verified', 'role:consumer'])
    ->name('consumer.reservations.store');
// POST = make new things

// Consumer routes - My Rescues section
Route::get('/my-rescues', [ConsumerController::class, 'rescues'])
    ->middleware(['auth', 'verified', 'role:consumer'])
    ->name('consumer.rescues');

// Consumer routes - My Rescues History section
Route::get('/my-rescues/history', [ConsumerController::class, 'rescueHistory'])
    ->middleware(['auth', 'verified', 'role:consumer'])
    ->name('consumer.rescues.history');

// Consumer routes - Cancel reservation
Route::patch('/my-rescues/{reservation}/cancel', [ConsumerController::class, 'cancelReservation'])
    ->middleware(['auth', 'verified', 'role:consumer'])
    ->name('consumer.reservations.cancel');


    
// Vendor routes - Dashboard section
Route::get('/vendor/dashboard', [VendorController::class, 'dashboard'])
    ->middleware(['auth', 'verified', 'role:vendor'])
    ->name('vendor.dashboard');

// Vendor routes - Food Listings section
Route::get('/vendor/surplus/create', [VendorController::class, 'createFoodListing'])
    ->middleware(['auth', 'verified', 'role:vendor'])
    ->name('vendor.food-listings.create');
// Vendor routes - Store food listing
Route::post('/vendor/surplus', [VendorController::class, 'storeFoodListing'])
    ->middleware(['auth', 'verified', 'role:vendor'])
    ->name('vendor.food-listings.store');

// Vendor routes - Edit food listing
Route::get('/vendor/food-listings/{foodListing}/edit', [VendorController::class, 'editFoodListing'])
    ->middleware(['auth', 'verified', 'role:vendor'])
    ->name('vendor.food-listings.edit');
// Vendor routes - Update food listing details
Route::patch('/vendor/food-listings/{foodListing}', [VendorController::class, 'updateFoodListing'])      // PATCH = update existing things
    ->middleware(['auth', 'verified', 'role:vendor'])
    ->name('vendor.food-listings.update');
// Vendor routes - Delete food listing
Route::delete('/vendor/food-listings/{foodListing}', [VendorController::class, 'destroyFoodListing'])
    ->middleware(['auth', 'verified', 'role:vendor'])
    ->name('vendor.food-listings.destroy');

// Vendor routes - Verify code page
Route::get('/vendor/verify-code', [VendorController::class, 'showVerifyCode'])
    ->middleware(['auth', 'verified', 'role:vendor'])
    ->name('vendor.verify-code.create');

// Vendor routes - Verify code submission
Route::post('/vendor/verify-code', [VendorController::class, 'verifyCode'])
    ->middleware(['auth', 'verified', 'role:vendor'])
    ->name('vendor.verify-code.store');



// Admin routes - Dashboard (TOP CARDS) and analytics section (BOTTOM CARDS)
Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.dashboard');

// Admin routes - Users management section
Route::get('/admin/users', [AdminUserController::class, 'users'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.users');

// Admin routes - Confirmation page before blocking a user
Route::get('/admin/users/{user}/confirm-block', [AdminUserController::class, 'confirmBlock'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.users.confirm-block');

// Admin routes - Block or unblock users
Route::patch('/admin/users/{user}/toggle-block', [AdminUserController::class, 'toggleUserBlock'])   // PATCH = update existing things
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.users.toggle-block');

// Admin routes - Grant vendor access to consumer users
Route::post('/admin/users/grant-vendor', [AdminUserController::class, 'grantVendorAccess'])     // POST = make new things
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.users.grant-vendor');

// Admin route - Update an existing vendor outlet opening and closing times
Route::patch('/admin/vendor-outlets/{vendorOutlet}/hours', [AdminUserController::class, 'updateOutletHours'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.vendor-outlets.hours.update');

// Admin routes - Revoke vendor access and revert user back to consumer
Route::patch('/admin/users/{user}/revoke-vendor', [AdminUserController::class, 'revokeVendorAccess'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.users.revoke-vendor');

// Admin routes - Reports and waste reduction export section
Route::get('/admin/reports', [AdminReportController::class, 'reports'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.reports');

// Admin routes - ML Train the unsold-risk model from Reports
Route::post('/admin/reports/train-risk-model', [AdminReportController::class, 'trainRiskModel'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.reports.train-risk-model');

// Admin routes - Preview experimental predictions without saving a model
Route::post('/admin/reports/preview-risk-model', [AdminReportController::class, 'previewRiskModel'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.reports.preview-risk-model');

// Admin routes - Freeze a separate candidate for independent evaluation
Route::post('/admin/reports/freeze-risk-candidate', [AdminReportController::class, 'freezeRiskCandidate'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.reports.freeze-risk-candidate');

// Admin routes - Evaluate the frozen candidate on later recorded outcomes
Route::post('/admin/reports/evaluate-risk-candidate', [AdminReportController::class, 'evaluateRiskCandidate'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.reports.evaluate-risk-candidate');

// Admin routes - Print report page
Route::get('/admin/reports/print', [AdminReportController::class, 'printReport'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.reports.print');

// Admin routes - Export report to CSV
Route::get('/admin/reports/export-csv', [AdminReportController::class, 'exportReportCsv'])
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.reports.export-csv');



// LARAVEL BREEZE - Profile routes (for user account management)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// LARAVEL BREEZE - Authentication routes (login, register, etc.)
require __DIR__.'/auth.php'; 
// routes\auth.php - shortcut to include all the authentication routes (login, register, logout, etc.) without writing all
