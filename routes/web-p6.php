<?php

use App\Http\Controllers\PdiTemplateController;
use App\Http\Controllers\SalesInvoiceController;
use App\Http\Controllers\VehicleDeliveryController;
use App\Http\Controllers\VehiclePdiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/settings/pdi-templates', [PdiTemplateController::class, 'index'])->middleware('can:settings.manage')->name('settings.pdi-templates.index');
    Route::post('/settings/pdi-templates', [PdiTemplateController::class, 'store'])->middleware('can:settings.manage')->name('settings.pdi-templates.store');
    Route::post('/settings/pdi-templates/{template}/versions', [PdiTemplateController::class, 'createVersion'])->middleware('can:settings.manage')->name('settings.pdi-templates.versions.store');
    Route::patch('/settings/pdi-templates/{template}/deactivate', [PdiTemplateController::class, 'deactivate'])->middleware('can:settings.manage')->name('settings.pdi-templates.deactivate');
    Route::get('/delivery/pdi', [VehiclePdiController::class, 'index'])->middleware('can:delivery.pdi.view')->name('pdi.index');
    Route::post('/delivery/pdi', [VehiclePdiController::class, 'store'])->middleware('can:delivery.pdi.manage')->name('pdi.store');
    Route::get('/delivery/pdi/{pdi}', [VehiclePdiController::class, 'show'])->middleware('can:delivery.pdi.view')->name('pdi.show');
    Route::put('/delivery/pdi/{pdi}/results', [VehiclePdiController::class, 'saveResults'])->middleware('can:delivery.pdi.manage')->name('pdi.results');
    Route::patch('/delivery/pdi/{pdi}/submit', [VehiclePdiController::class, 'submitForApproval'])->middleware('can:delivery.pdi.approve')->name('pdi.submit');
    Route::patch('/delivery/pdi/{pdi}/reopen', [VehiclePdiController::class, 'failAndReopen'])->middleware('can:delivery.pdi.approve')->name('pdi.reopen');

    Route::get('/sales/invoices', [SalesInvoiceController::class, 'index'])->middleware('can:sales-invoices.view')->name('sales-invoices.index');
    Route::post('/sales/orders/{salesOrder}/invoice', [SalesInvoiceController::class, 'issue'])->middleware('can:sales-invoices.issue')->name('sales-invoices.issue');
    Route::get('/sales/invoices/{salesInvoice}/pdf', [SalesInvoiceController::class, 'downloadPdf'])->middleware('can:sales-invoices.view')->name('sales-invoices.pdf');
    Route::post('/sales/invoices/{salesInvoice}/whatsapp', [SalesInvoiceController::class, 'sendPdfViaWhatsApp'])->middleware('can:sales-invoices.view')->name('sales-invoices.whatsapp');
    Route::get('/sales/invoices/{salesInvoice}', [SalesInvoiceController::class, 'show'])->middleware('can:sales-invoices.view')->name('sales-invoices.show');
    Route::post('/sales/invoices/{salesInvoice}/receipts', [SalesInvoiceController::class, 'collectPayment'])->middleware('can:sales-invoices.collect')->name('sales-invoices.receipts.store');

    Route::get('/delivery', [VehicleDeliveryController::class, 'index'])->middleware('can:delivery.view')->name('deliveries.index');
    Route::post('/delivery/orders/{salesOrder}/schedule', [VehicleDeliveryController::class, 'schedule'])->middleware('can:delivery.manage')->name('deliveries.schedule');
    Route::patch('/delivery/{delivery}/complete', [VehicleDeliveryController::class, 'complete'])->middleware('can:delivery.complete')->name('deliveries.complete');
});
