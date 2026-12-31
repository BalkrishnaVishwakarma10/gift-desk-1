<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\AdminRegisterController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\CourierSettingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FulfillmentController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderNoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentStatusController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn () => redirect()->route('login'));

Route::middleware('guest')->group(static function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.store');

    // Admin secret registration routes (accessible only via specific secret URL/token)
    Route::get('/admin/register/{secret?}', [AdminRegisterController::class, 'create'])->name('admin.register');
    Route::post('/admin/register/{secret?}', [AdminRegisterController::class, 'store'])->middleware('throttle:5,1')->name('admin.register.store');
});

// ── Client Portal Public Token-Based Routes ──
Route::get('/portal/login', [ClientPortalController::class, 'showLoginForm'])->name('portal.login');
Route::post('/portal/login', [ClientPortalController::class, 'login'])->middleware('throttle:20,1')->name('portal.login.submit');

Route::get('/portal/logout', [ClientPortalController::class, 'logout'])->name('portal.logout');
Route::get('/portal/projects/{token}', [ClientPortalController::class, 'show'])->name('portal.project.show');
Route::get('/portal/projects/{token}/export', [ClientPortalController::class, 'export'])->name('portal.project.export');

Route::middleware('auth')->group(static function (): void {
    // ── Common Authenticated Routes (All Roles) ──
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // ── Office-Only Routes (Admin & Back Office; Field Staff redirected to My Visits) ──
    Route::middleware('office')->group(static function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // ── Admin-Only Restricted Routes ──
    Route::middleware('admin')->group(static function (): void {
        // Profile Management & Password
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

        // Warehouses Management
        Route::get('/warehouses', [WarehouseController::class, 'index'])->name('warehouses.index');
        Route::post('/warehouses', [WarehouseController::class, 'store'])->name('warehouses.store');
        Route::get('/warehouses/shipmozo-api', [WarehouseController::class, 'getWarehousesFromApi'])->name('warehouses.api-list');
        Route::post('/warehouses/import-api', [WarehouseController::class, 'syncFromApi'])->name('warehouses.import-api');
        Route::get('/warehouses/details', [WarehouseController::class, 'getDetails'])->name('warehouses.details');
        Route::put('/warehouses/{warehouse}', [WarehouseController::class, 'update'])->name('warehouses.update');
        Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])->name('warehouses.destroy');
        Route::post('/warehouses/{warehouse}/set-default', [WarehouseController::class, 'setDefault'])->name('warehouses.set-default');

        // Activity Logs
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

        // Project Create, Edit, Delete, Bulk Delete, Client Portal
        Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::post('/projects/bulk-delete', [ProjectController::class, 'bulkDestroy'])->name('projects.bulk-delete');
        Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
        Route::post('/projects/{project}/send-to-client', [ProjectController::class, 'sendToClient'])->name('projects.send-to-client');

        // Order Create, Edit, Delete, Bulk Delete, Import
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/import', [OrderController::class, 'import'])->name('orders.import');
        Route::post('/orders/bulk-delete', [OrderController::class, 'bulkDestroy'])->name('orders.bulk-delete');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

        // User Management
        Route::resource('users', UserController::class)->except(['show']);

        // Courier Settings & Maruti AWB Inventory
        Route::get('/courier-settings', [CourierSettingsController::class, 'edit'])->name('courier-settings.edit');
        Route::post('/courier-settings', [CourierSettingsController::class, 'store'])->name('courier-settings.store');
        Route::post('/courier-settings/test', [CourierSettingsController::class, 'testConnection'])->name('courier-settings.test');
        Route::post('/courier-settings/maruti-awb/upload', [CourierSettingsController::class, 'uploadMarutiAwbs'])->name('courier-settings.maruti-awb.upload');
        Route::get('/courier-settings/maruti-awb/sample', [CourierSettingsController::class, 'downloadSampleMarutiAwbCsv'])->name('courier-settings.maruti-awb.sample');
        Route::get('/courier-settings/maruti-awb/export', [CourierSettingsController::class, 'exportMarutiAwbs'])->name('courier-settings.maruti-awb.export');
        Route::put('/courier-settings/{id}', [CourierSettingsController::class, 'update'])->name('courier-settings.update');
        Route::delete('/courier-settings/{id}', [CourierSettingsController::class, 'destroy'])->name('courier-settings.destroy');
        Route::patch('/courier-settings/{id}/toggle', [CourierSettingsController::class, 'toggleActive'])->name('courier-settings.toggle');
        Route::post('/courier-settings/{partnerId}/api', [CourierSettingsController::class, 'addApi'])->name('courier-settings.add-api');
        Route::delete('/courier-settings/{partnerId}/api/{apiId}', [CourierSettingsController::class, 'deleteApi'])->name('courier-settings.delete-api');

        // Project Fulfillment Module
        Route::get('/fulfillment', [FulfillmentController::class, 'index'])->name('fulfillment.index');
        Route::get('/fulfillment/{project}', [FulfillmentController::class, 'show'])->name('fulfillment.show');
        Route::put('/fulfillment/{project}', [FulfillmentController::class, 'update'])->name('fulfillment.update');
        Route::post('/fulfillment/{project}/requirements', [FulfillmentController::class, 'storeRequirement'])->name('fulfillment.requirements.store');
        Route::put('/fulfillment/{project}/requirements/{index}', [FulfillmentController::class, 'updateRequirement'])->name('fulfillment.requirements.update');
        Route::post('/fulfillment/{project}/requirements/{index}/reset', [FulfillmentController::class, 'resetRequirement'])->name('fulfillment.requirements.reset');
        Route::delete('/fulfillment/{project}/requirements/{index}', [FulfillmentController::class, 'destroyRequirement'])->name('fulfillment.requirements.destroy');
        Route::post('/fulfillment/{project}/log', [FulfillmentController::class, 'logProcurement'])->name('fulfillment.log-procurement');
    });

    // Projects: View Only for Back Office (Index & Show) & Selection
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/clear-active', [ProjectController::class, 'clearActive'])->name('projects.clear-active');
    Route::get('/projects/{project}/select', [ProjectController::class, 'select'])->name('projects.select');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

    // Orders: View and Shipment Actions (Admin & Back Office)
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/export-report', [OrderController::class, 'exportReport'])->name('orders.export-report');
    Route::post('/orders/bulk-action', [OrderController::class, 'bulkAction'])->name('orders.bulk-action');
    Route::match(['get', 'post'], '/orders/bulk-label-sheet', [OrderController::class, 'bulkLabelSheet'])->name('orders.bulk-label-sheet');
    Route::post('/orders/bulk-mark-printed', [OrderController::class, 'bulkMarkPrinted'])->name('orders.bulk-mark-printed');
    Route::get('/orders/bulk-shipment', [ShipmentController::class, 'bulkShipmentForm'])->name('orders.bulk-shipment');
    Route::get('/orders/download-sample', [OrderController::class, 'downloadSample'])->name('orders.download-sample');
    Route::get('/orders/download-import-errors/{token}', [OrderController::class, 'downloadImportErrors'])->name('orders.download-import-errors');
    Route::get('/api/orders/check-duplicate', [OrderController::class, 'checkDuplicate'])->name('orders.check-duplicate');
    Route::post('/orders/refresh-tracking', [OrderController::class, 'refreshTracking'])->name('orders.refresh-tracking');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/shipment-status', [ShipmentStatusController::class, 'update'])->name('orders.shipment-status.update');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status.update');
    Route::patch('/orders/{order}/dimensions', [OrderController::class, 'updateDimensions'])->name('orders.dimensions.update');
    Route::get('/orders/{order}/suggestion', [OrderController::class, 'getSuggestion'])->name('orders.suggestion');
    Route::post('/orders/{order}/label', [DocumentController::class, 'label'])->name('orders.label');
    Route::post('/orders/{order}/invoice', [DocumentController::class, 'invoice'])->name('orders.invoice');
    Route::get('/orders/{order}/shipment', [OrderController::class, 'shipmentForm'])->name('orders.shipment.form');
    Route::post('/orders/{order}/shipment', [OrderController::class, 'bookShipment'])->name('orders.shipment.book');
    Route::post('/orders/{order}/manual-booking', [OrderController::class, 'manualBooking'])->name('orders.manual-booking');
    Route::post('/orders/{order}/mark-lost', [OrderController::class, 'markShipmentLost'])->name('orders.mark-lost');
    Route::post('/orders/{order}/rto/mark-delivered', [OrderController::class, 'markRtoDelivered'])->name('orders.rto.mark-delivered');
    Route::post('/orders/{order}/rto/reship', [OrderController::class, 'reshipRto'])->name('orders.rto.reship');
    Route::post('/orders/{order}/rto/close', [OrderController::class, 'closeRto'])->name('orders.rto.close');
    Route::get('/orders/{order}/notes', [OrderNoteController::class, 'index'])->name('orders.notes.index');
    Route::post('/orders/{order}/notes', [OrderNoteController::class, 'store'])->name('orders.notes.store');

    // Redesigned Shipment Module routes (Admin & Back Office)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/api/shipments/booked', [ShipmentController::class, 'getBookedOrders']);
    Route::post('/api/shipments/check-rates', [ShipmentController::class, 'checkRates']);
    Route::post('/api/shipments/check-rates-sample', [ShipmentController::class, 'checkRatesSample']);
    Route::post('/api/shipments/check-all-rates', [ShipmentController::class, 'checkAllRates']);
    Route::post('/api/shipments/create', [ShipmentController::class, 'createShipment']);
    Route::post('/api/shipments/bulk-create', [ShipmentController::class, 'bulkCreateShipments']);
    Route::post('/api/shipments/cancel', [ShipmentController::class, 'cancelShipment'])->name('shipments.cancel');
    Route::post('/api/shipments/track', [ShipmentController::class, 'trackShipment']);
    Route::post('/api/shipments/sync-tracking', [ShipmentController::class, 'syncTrackingStatus']);
    Route::get('/api/orders/{order}/shipment-form', [ShipmentController::class, 'getShipmentFormData']);

    // Manifest routes (Admin & Back Office have full access)
    Route::get('/manifest', [ManifestController::class, 'index'])->name('manifest.index');
    Route::get('/manifest/create', [ManifestController::class, 'create'])->name('manifest.create');
    Route::post('/manifest/scan', [ManifestController::class, 'scan'])->name('manifest.scan');
    Route::post('/manifest/remove-item', [ManifestController::class, 'removeItem'])->name('manifest.remove-item');
    Route::post('/manifest', [ManifestController::class, 'store'])->name('manifest.store');
    Route::get('/manifest/{manifest}', [ManifestController::class, 'show'])->name('manifest.show');
    Route::get('/manifest/{manifest}/download-receipt', [ManifestController::class, 'downloadReceipt'])->name('manifest.download-receipt');
    Route::post('/manifest/{manifest}/upload-receipt', [ManifestController::class, 'uploadReceipt'])->name('manifest.upload-receipt');
    Route::get('/manifest/{manifest}/download-uploaded-receipt', [ManifestController::class, 'downloadUploadedReceipt'])->name('manifest.download-uploaded-receipt');
    Route::get('/manifest/{manifest}/download-awb', [ManifestController::class, 'downloadAwb'])->name('manifest.download-awb');
    Route::post('/manifest/order/{order}', [ManifestController::class, 'manifestIndividual']);
    Route::post('/manifest/order/{order}/manifest', [ManifestController::class, 'manifestIndividual'])->name('manifest.order.manifest');
    Route::post('/manifest/order/{order}/cancel-booking', [ManifestController::class, 'cancelBookingIndividual'])->name('manifest.order.cancel-booking');
    Route::post('/manifest/bulk-action', [ManifestController::class, 'bulkAction'])->name('manifest.bulk-action');
    });
});
