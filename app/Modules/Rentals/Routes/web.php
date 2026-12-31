<?php

declare(strict_types=1);

use App\Modules\Rentals\Http\Controllers\RentalDashboardController;
use App\Modules\Rentals\Http\Controllers\RentalSiteController;
use App\Modules\Rentals\Http\Controllers\RentalSiteTransactionController;
use App\Modules\Rentals\Http\Controllers\RentalStaffController;
use App\Modules\Rentals\Http\Controllers\RentalVisitController;
use App\Modules\Rentals\Http\Controllers\RentalVisitPhotoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('rentals')->name('rentals.')->group(static function (): void {
    // ── Office-Only Rental Management Routes (Admin & Back Office) ──
    Route::middleware('office')->group(static function (): void {
        // Dashboard
        Route::get('/', RentalDashboardController::class)->name('dashboard');

        // Sites
        Route::get('/sites', [RentalSiteController::class, 'index'])->name('sites.index');
        Route::get('/sites/create', [RentalSiteController::class, 'create'])->name('sites.create');
        Route::post('/sites', [RentalSiteController::class, 'store'])->name('sites.store');
        Route::get('/sites/{site}', [RentalSiteController::class, 'show'])->name('sites.show');
        Route::get('/sites/{site}/edit', [RentalSiteController::class, 'edit'])->name('sites.edit');
        Route::get('/sites/{site}/contract', [RentalSiteController::class, 'downloadContract'])->name('sites.contract');
        Route::put('/sites/{site}', [RentalSiteController::class, 'update'])->name('sites.update');
        Route::patch('/sites/{site}/status', [RentalSiteController::class, 'updateStatus'])->name('sites.status');
        Route::delete('/sites/{site}', [RentalSiteController::class, 'destroy'])->middleware('admin')->name('sites.destroy');

        // Site Expenses & Income Breakdown
        Route::post('/sites/{site}/transactions', [RentalSiteTransactionController::class, 'store'])->name('sites.transactions.store');
        Route::delete('/sites/{site}/transactions/{transaction}', [RentalSiteTransactionController::class, 'destroy'])->middleware('admin')->name('sites.transactions.destroy');

        // Visits Management
        Route::get('/visits', [RentalVisitController::class, 'index'])->name('visits.index');
        Route::get('/visits/create', [RentalVisitController::class, 'create'])->name('visits.create');
        Route::post('/visits', [RentalVisitController::class, 'store'])->name('visits.store');
        Route::post('/sites/{site}/visits/generate-series', [RentalVisitController::class, 'generateSeries'])->name('sites.visits.generate-series');
        Route::patch('/visits/{visit}/assign', [RentalVisitController::class, 'assignStaff'])->name('visits.assign');
        Route::patch('/visits/{visit}/assign-another', [RentalVisitController::class, 'assignAnother'])->name('visits.assign-another');
        Route::post('/visits/{visit}/mark-done', [RentalVisitController::class, 'markDone'])->name('visits.mark-done');
        Route::post('/visits/{visit}/mark-missed', [RentalVisitController::class, 'markMissed'])->name('visits.mark-missed');
        Route::post('/visits/{visit}/cancel', [RentalVisitController::class, 'cancel'])->name('visits.cancel');
        Route::delete('/visits/{visit}', [RentalVisitController::class, 'destroy'])->middleware('admin')->name('visits.destroy');

        // Field Staff Management (Rental Desk only — Admin)
        Route::middleware('admin')->prefix('staff')->name('staff.')->group(static function (): void {
            Route::get('/', [RentalStaffController::class, 'index'])->name('index');
            Route::get('/create', [RentalStaffController::class, 'create'])->name('create');
            Route::post('/', [RentalStaffController::class, 'store'])->name('store');
            Route::get('/{staff}/edit', [RentalStaffController::class, 'edit'])->name('edit');
            Route::put('/{staff}', [RentalStaffController::class, 'update'])->name('update');
            Route::delete('/{staff}', [RentalStaffController::class, 'destroy'])->name('destroy');
        });
    });

    // ── Shared Rental Routes (Admin, Back Office & Assigned Field Staff) ──
    Route::get('/my-visits', [RentalVisitController::class, 'myVisits'])->name('my-visits');
    Route::get('/visits/{visit}', [RentalVisitController::class, 'show'])->name('visits.show');
    Route::get('/visits/{visit}/complete', [RentalVisitController::class, 'completeForm'])->name('visits.complete-form');
    Route::post('/visits/{visit}/complete', [RentalVisitController::class, 'complete'])->name('visits.complete');
    Route::post('/visits/{visit}/photos', [RentalVisitPhotoController::class, 'store'])->name('visits.photos.store');
    Route::get('/photos/{photo}/view', [RentalVisitPhotoController::class, 'show'])->name('photos.view');
    Route::delete('/photos/{photo}', [RentalVisitPhotoController::class, 'destroy'])->name('photos.destroy');
});
