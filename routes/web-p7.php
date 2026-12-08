<?php

use App\Http\Controllers\ServiceAppointmentController;
use App\Http\Controllers\ServiceInvoiceController;
use App\Http\Controllers\ServiceJobCardController;
use App\Http\Controllers\ServicePartConsumptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('service')->group(function () {
    Route::get('/appointments', [ServiceAppointmentController::class, 'index'])->middleware('can:service.appointments.view')->name('service.appointments.index');
    Route::post('/appointments', [ServiceAppointmentController::class, 'store'])->middleware('can:service.appointments.manage')->name('service.appointments.store');
    Route::patch('/appointments/{appointment}/cancel', [ServiceAppointmentController::class, 'cancel'])->middleware('can:service.appointments.manage')->name('service.appointments.cancel');

    Route::get('/job-cards', [ServiceJobCardController::class, 'index'])->middleware('can:service.job-cards.view')->name('service.job-cards.index');
    Route::post('/appointments/{appointment}/receive', [ServiceJobCardController::class, 'receive'])->middleware('can:service.job-cards.create')->name('service.job-cards.receive');
    Route::get('/job-cards/{jobCard}', [ServiceJobCardController::class, 'show'])->middleware('can:service.job-cards.view')->name('service.job-cards.show');
    Route::post('/job-cards/{jobCard}/diagnosis', [ServiceJobCardController::class, 'diagnose'])->middleware('can:service.job-cards.diagnose')->name('service.job-cards.diagnose');
    Route::get('/job-cards/{jobCard}/estimate/pdf', [ServiceJobCardController::class, 'downloadEstimatePdf'])->middleware('can:service.job-cards.view')->name('service.job-cards.download-estimate-pdf');
    Route::post('/job-cards/{jobCard}/estimate/whatsapp', [ServiceJobCardController::class, 'sendEstimatePdfViaWhatsApp'])->middleware('can:service.job-cards.view')->name('service.job-cards.send-estimate-whatsapp');
    Route::post('/job-cards/{jobCard}/estimate', [ServiceJobCardController::class, 'saveEstimate'])->middleware('can:service.estimates.manage')->name('service.job-cards.estimate');
    Route::patch('/job-cards/{jobCard}/estimate-decision', [ServiceJobCardController::class, 'customerDecision'])->middleware('can:service.estimates.approve')->name('service.job-cards.estimate-decision');
    Route::patch('/job-cards/{jobCard}/assign-technician', [ServiceJobCardController::class, 'assignTechnician'])->middleware('can:service.job-cards.assign')->name('service.job-cards.assign');
    Route::patch('/job-cards/{jobCard}/start', [ServiceJobCardController::class, 'startRepair'])->middleware('can:service.job-cards.progress')->name('service.job-cards.start');
    Route::post('/job-cards/{jobCard}/updates', [ServiceJobCardController::class, 'updateProgress'])->middleware('can:service.job-cards.progress')->name('service.job-cards.updates');
    Route::patch('/job-cards/{jobCard}/submit-qc', [ServiceJobCardController::class, 'submitQc'])->middleware('can:service.job-cards.qc')->name('service.job-cards.submit-qc');
    Route::patch('/job-cards/{jobCard}/qc-decision', [ServiceJobCardController::class, 'completeQc'])->middleware('can:service.job-cards.qc-approve')->name('service.job-cards.qc-decision');
    Route::patch('/job-cards/{jobCard}/close', [ServiceJobCardController::class, 'close'])->middleware('can:service.job-cards.close')->name('service.job-cards.close');

    Route::post('/job-cards/{jobCard}/parts', [ServicePartConsumptionController::class, 'issue'])->middleware('can:service.parts.issue')->name('service.job-cards.parts.issue');
    Route::post('/job-cards/{jobCard}/parts/{consumption}/reverse', [ServicePartConsumptionController::class, 'reverse'])->middleware('can:service.parts.issue')->name('service.job-cards.parts.reverse');
    Route::post('/job-cards/{jobCard}/invoice', [ServiceInvoiceController::class, 'issue'])->middleware('can:service.invoices.issue')->name('service.invoices.issue');
    Route::get('/invoices/{invoice}/pdf', [ServiceInvoiceController::class, 'downloadPdf'])->middleware('can:service.invoices.view')->name('service.invoices.download-pdf');
    Route::get('/invoices', [ServiceInvoiceController::class, 'index'])->middleware('can:service.invoices.view')->name('service.invoices.index');
    Route::post('/invoices/{invoice}/whatsapp', [ServiceInvoiceController::class, 'sendPdfViaWhatsApp'])->middleware('can:service.invoices.view')->name('service.invoices.send-whatsapp');
    Route::get('/invoices/{invoice}', [ServiceInvoiceController::class, 'show'])->middleware('can:service.invoices.view')->name('service.invoices.show');
    Route::post('/invoices/{invoice}/receipts', [ServiceInvoiceController::class, 'collect'])->middleware('can:service.invoices.collect')->name('service.invoices.collect');
});
