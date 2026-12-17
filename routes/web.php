<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\RfqController;
use App\Http\Controllers\GroupPurchaseRequestController;
use App\Http\Controllers\TwgReportController;
use App\Http\Controllers\AbstractOfQuotationController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\JobOrderController;
use App\Http\Controllers\ActivityLogController;

Route::redirect('/', '/login');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Purchase requests: open to every role, the PurchaseRequestPolicy decides
    Route::get('/purchase-requests/{purchaseRequest}/print', [PurchaseRequestController::class, 'printPreview'])
        ->name('purchase-requests.print');
    Route::get('/purchase-requests/review', [PurchaseRequestController::class, 'review'])
        ->name('purchase-requests.review');   // <-- here, above the resource
    Route::post('/purchase-requests/{purchaseRequest}/submit', [PurchaseRequestController::class, 'submit'])->name('purchase-requests.submit');
    Route::post('/purchase-requests/{purchaseRequest}/accept', [PurchaseRequestController::class, 'accept'])->name('purchase-requests.accept');
    Route::post('/purchase-requests/{purchaseRequest}/reopen', [PurchaseRequestController::class, 'reopen'])->name('purchase-requests.reopen');
    Route::resource('purchase-requests', PurchaseRequestController::class);
    Route::post('/purchase-requests/{purchaseRequest}/cancel-reopen', [PurchaseRequestController::class, 'cancelReopen'])->name('purchase-requests.cancel-reopen');

    // Everything below: staff only (BAC, Admin, Procurement). End users get a 403.
    Route::middleware('staff')->group(function () {
        Route::resource('purchase-requests.rfqs', RfqController::class)->shallow()->except(['index']);
        Route::get('/rfqs/{rfq}/print', [RfqController::class, 'printPreview'])->name('rfqs.print');

        Route::get('/group-purchase-requests/create', [GroupPurchaseRequestController::class, 'create'])->name('group-purchase-requests.create');
        Route::post('/group-purchase-requests', [GroupPurchaseRequestController::class, 'store'])->name('group-purchase-requests.store');
        Route::delete('/group-purchase-requests/{purchaseRequest}', [GroupPurchaseRequestController::class, 'destroy'])->name('group-purchase-requests.destroy');

        Route::resource('rfqs.twg-reports', TwgReportController::class)->shallow()->except(['index']);
        Route::get('/twg-reports/{twgReport}/print', [TwgReportController::class, 'printPreview'])->name('twg-reports.print');

        Route::resource('twg-reports.abstracts', AbstractOfQuotationController::class)->shallow()->except(['index']);
        Route::get('/abstracts/{abstract}/print', [AbstractOfQuotationController::class, 'printPreview'])->name('abstracts.print');

        Route::resource('abstracts.purchase-orders', PurchaseOrderController::class)->shallow()->except(['index']);
        Route::get('/purchase-orders/{purchaseOrder}/print', [PurchaseOrderController::class, 'printPreview'])->name('purchase-orders.print');

        Route::resource('abstracts.job-orders', JobOrderController::class)->shallow()->except(['index']);
        Route::get('/job-orders/{jobOrder}/print', [JobOrderController::class, 'printPreview'])->name('job-orders.print');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/purchase-requests/{purchaseRequest}/logs', [ActivityLogController::class, 'forPurchaseRequest'])
            ->name('purchase-requests.logs');
    });
});

require __DIR__.'/auth.php';