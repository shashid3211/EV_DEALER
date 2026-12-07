<?php

use App\Http\Controllers\PartCompatibilityController;
use App\Http\Controllers\PartInventoryController;
use App\Http\Controllers\PartLocationController;
use App\Http\Controllers\PartReservationController;
use App\Http\Controllers\PartStockCountController;
use App\Http\Controllers\PartStockTransferController;
use App\Http\Controllers\SupplierPartReturnController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('parts')->group(function () {
    Route::get('/locations', [PartLocationController::class, 'index'])->middleware('can:parts.locations.view')->name('parts.locations.index');
    Route::post('/locations', [PartLocationController::class, 'store'])->middleware('can:parts.locations.manage')->name('parts.locations.store');
    Route::post('/locations/{location}/bins', [PartLocationController::class, 'createBin'])->middleware('can:parts.locations.manage')->name('parts.locations.bins.store');

    Route::post('/catalogue/{sparePart}/compatibility', [PartCompatibilityController::class, 'store'])->middleware('can:parts.catalogue.manage')->name('parts.compatibility.store');
    Route::delete('/compatibility/{compatibility}', [PartCompatibilityController::class, 'destroy'])->middleware('can:parts.catalogue.manage')->name('parts.compatibility.destroy');

    Route::get('/stock', [PartInventoryController::class, 'index'])->middleware('can:parts.stock.view')->name('parts.stock.index');
    Route::post('/stock/adjust', [PartInventoryController::class, 'adjust'])->middleware('can:parts.stock.adjust')->name('parts.stock.adjust');
    Route::get('/catalogue/{sparePart}/movements', [PartInventoryController::class, 'movements'])->middleware('can:parts.stock.view')->name('parts.stock.movements');

    Route::post('/reservations', [PartReservationController::class, 'store'])->middleware('can:parts.reservations.manage')->name('parts.reservations.store');
    Route::patch('/reservations/{reservation}/release', [PartReservationController::class, 'release'])->middleware('can:parts.reservations.manage')->name('parts.reservations.release');

    Route::post('/transfers', [PartStockTransferController::class, 'store'])->middleware('can:parts.transfers.manage')->name('parts.transfers.store');
    Route::patch('/transfers/{transfer}/dispatch', [PartStockTransferController::class, 'dispatch'])->middleware('can:parts.transfers.manage')->name('parts.transfers.dispatch');
    Route::patch('/transfers/{transfer}/receive', [PartStockTransferController::class, 'receive'])->middleware('can:parts.transfers.receive')->name('parts.transfers.receive');

    Route::get('/stock-counts/{count}', [PartStockCountController::class, 'show'])->middleware('can:parts.stock.view')->name('parts.stock-counts.show');
    Route::post('/stock-counts', [PartStockCountController::class, 'store'])->middleware('can:parts.stock-counts.manage')->name('parts.stock-counts.store');
    Route::put('/stock-counts/{count}/lines', [PartStockCountController::class, 'recordLines'])->middleware('can:parts.stock-counts.manage')->name('parts.stock-counts.lines');
    Route::patch('/stock-counts/{count}/approve', [PartStockCountController::class, 'approve'])->middleware('can:parts.stock-counts.approve')->name('parts.stock-counts.approve');

    Route::post('/supplier-returns', [SupplierPartReturnController::class, 'store'])->middleware('can:parts.supplier-returns.manage')->name('parts.supplier-returns.store');
});

Route::middleware(['auth'])->prefix('parts')->group(function () {
    Route::get('/operations', [\App\Http\Controllers\PartOperationsController::class, 'index'])->middleware('can:parts.stock.view')->name('parts.operations.index');
});
