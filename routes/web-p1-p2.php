<?php

use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/catalogue', [CatalogueController::class, 'index'])->middleware('can:catalogue.view')->name('catalogue.index');
    Route::post('/catalogue/brands', [CatalogueController::class, 'storeBrand'])->middleware('can:catalogue.manage')->name('catalogue.brands.store');
    Route::post('/catalogue/models', [CatalogueController::class, 'storeModel'])->middleware('can:catalogue.manage')->name('catalogue.models.store');
    Route::post('/catalogue/variants', [CatalogueController::class, 'storeVariant'])->middleware('can:catalogue.manage')->name('catalogue.variants.store');
    Route::put('/catalogue/brands/{brand}', [CatalogueController::class, 'updateBrand'])->middleware('can:catalogue.manage')->name('catalogue.brands.update');
    Route::put('/catalogue/models/{model}', [CatalogueController::class, 'updateModel'])->middleware('can:catalogue.manage')->name('catalogue.models.update');
    Route::put('/catalogue/variants/{variant}', [CatalogueController::class, 'updateVariant'])->middleware('can:catalogue.manage')->name('catalogue.variants.update');
    Route::patch('/catalogue/models/{model}/deactivate', [CatalogueController::class, 'deactivateModel'])->middleware('can:catalogue.manage')->name('catalogue.models.deactivate');
    Route::patch('/catalogue/brands/{brand}/deactivate', [CatalogueController::class, 'deactivateBrand'])->middleware('can:catalogue.manage')->name('catalogue.brands.deactivate');
    Route::patch('/catalogue/variants/{variant}/deactivate', [CatalogueController::class, 'deactivateVariant'])->middleware('can:catalogue.manage')->name('catalogue.variants.deactivate');

    Route::get('/vehicles', [VehicleController::class, 'index'])->middleware('can:vehicles.view')->name('vehicles.index');
    Route::post('/vehicles', [VehicleController::class, 'store'])->middleware('can:vehicles.create')->name('vehicles.store');
    Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->middleware('can:vehicles.view')->name('vehicles.show');
    Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->middleware('can:vehicles.update')->name('vehicles.update');
    Route::post('/vehicles/{vehicle}/transfer', [VehicleController::class, 'transfer'])->middleware('can:vehicles.move')->name('vehicles.transfer');

    Route::get('/settings/master-data', [MasterDataController::class, 'index'])->middleware('can:settings.manage')->name('settings.master-data.index');
    Route::post('/settings/master-data', [MasterDataController::class, 'store'])->middleware('can:settings.manage')->name('settings.master-data.store');
    Route::put('/settings/master-data/{type}/{id}', [MasterDataController::class, 'update'])->middleware('can:settings.manage')->name('settings.master-data.update');
    Route::patch('/settings/master-data/{type}/{id}/deactivate', [MasterDataController::class, 'deactivate'])->middleware('can:settings.manage')->name('settings.master-data.deactivate');
    Route::post('/settings/quotation-items', [MasterDataController::class, 'storeQuotationItem'])->middleware('can:settings.manage')->name('settings.quotation-items.store');
    Route::put('/settings/quotation-items/{quotationItem}', [MasterDataController::class, 'updateQuotationItem'])->middleware('can:settings.manage')->name('settings.quotation-items.update');
    Route::patch('/settings/quotation-items/{quotationItem}/deactivate', [MasterDataController::class, 'deactivateQuotationItem'])->middleware('can:settings.manage')->name('settings.quotation-items.deactivate');
    Route::post('/settings/invoice-items', [MasterDataController::class, 'storeInvoiceItem'])->middleware('can:settings.manage')->name('settings.invoice-items.store');
    Route::put('/settings/invoice-items/{invoiceItem}', [MasterDataController::class, 'updateInvoiceItem'])->middleware('can:settings.manage')->name('settings.invoice-items.update');
    Route::patch('/settings/invoice-items/{invoiceItem}/deactivate', [MasterDataController::class, 'deactivateInvoiceItem'])->middleware('can:settings.manage')->name('settings.invoice-items.deactivate');
    Route::post('/settings/service-estimate-items', [MasterDataController::class, 'storeServiceEstimateItem'])->middleware('can:settings.manage')->name('settings.service-estimate-items.store');
    Route::put('/settings/service-estimate-items/{serviceEstimateItem}', [MasterDataController::class, 'updateServiceEstimateItem'])->middleware('can:settings.manage')->name('settings.service-estimate-items.update');
    Route::patch('/settings/service-estimate-items/{serviceEstimateItem}/deactivate', [MasterDataController::class, 'deactivateServiceEstimateItem'])->middleware('can:settings.manage')->name('settings.service-estimate-items.deactivate');
    Route::post('/settings/appointment-sources', [MasterDataController::class, 'storeAppointmentSource'])->middleware('can:settings.manage')->name('settings.appointment-sources.store');
    Route::put('/settings/appointment-sources/{appointmentSource}', [MasterDataController::class, 'updateAppointmentSource'])->middleware('can:settings.manage')->name('settings.appointment-sources.update');
    Route::patch('/settings/appointment-sources/{appointmentSource}/deactivate', [MasterDataController::class, 'deactivateAppointmentSource'])->middleware('can:settings.manage')->name('settings.appointment-sources.deactivate');
});
