<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\QuotationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/sales/quotations', [QuotationController::class, 'index'])->middleware('can:sales.view')->name('quotations.index');
    Route::post('/sales/quotations', [QuotationController::class, 'store'])->middleware('can:sales.create')->name('quotations.store');
    Route::get('/sales/quotations/{quotation}/pdf', [QuotationController::class, 'downloadPdf'])->middleware('can:sales.view')->name('quotations.pdf');
    Route::post('/sales/quotations/{quotation}/whatsapp', [QuotationController::class, 'sendPdfViaWhatsApp'])->middleware('can:sales.view')->name('quotations.whatsapp');
    Route::get('/sales/quotations/{quotation}', [QuotationController::class, 'show'])->middleware('can:sales.view')->name('quotations.show');
    Route::patch('/sales/quotations/{quotation}/submit', [QuotationController::class, 'submitForApproval'])->middleware('can:sales.create')->name('quotations.submit');
    Route::patch('/sales/quotations/{quotation}/approve', [QuotationController::class, 'approve'])->middleware('can:sales.discount.approve')->name('quotations.approve');

    Route::get('/sales/bookings', [BookingController::class, 'index'])->middleware('can:sales.view')->name('bookings.index');
    Route::post('/sales/bookings', [BookingController::class, 'store'])->middleware('can:sales.create')->name('bookings.store');
    Route::get('/sales/bookings/{booking}/payments/{payment}/receipt/pdf', [BookingController::class, 'downloadAdvanceReceiptPdf'])->middleware('can:sales.view')->name('bookings.payments.receipt.pdf');
    Route::post('/sales/bookings/{booking}/payments/{payment}/receipt/whatsapp', [BookingController::class, 'sendAdvanceReceiptPdfViaWhatsApp'])->middleware('can:sales.view')->name('bookings.payments.receipt.whatsapp');
    Route::get('/sales/bookings/{booking}', [BookingController::class, 'show'])->middleware('can:sales.view')->name('bookings.show');
    Route::patch('/sales/bookings/{booking}/allocate', [BookingController::class, 'allocate'])->middleware('can:sales.allocate')->name('bookings.allocate');
    Route::patch('/sales/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('can:sales.cancel')->name('bookings.cancel');
    Route::post('/sales/bookings/{booking}/sales-order', [BookingController::class, 'convertToSalesOrder'])->middleware('can:sales.create')->name('bookings.sales-order');
    Route::get('/sales/orders/{salesOrder}/proforma/pdf', [BookingController::class, 'downloadProformaInvoicePdf'])->middleware('can:sales.view')->name('sales-orders.proforma.pdf');
    Route::post('/sales/orders/{salesOrder}/proforma/whatsapp', [BookingController::class, 'sendProformaInvoiceViaWhatsApp'])->middleware('can:sales.view')->name('sales-orders.proforma.whatsapp');
});
