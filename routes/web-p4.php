<?php

use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\VehicleInventoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/procurement/suppliers', [SupplierController::class, 'index'])->middleware('can:procurement.view')->name('suppliers.index');
    Route::get('/procurement/suppliers/{supplier}', [SupplierController::class, 'show'])->middleware('can:procurement.view')->name('suppliers.show');
    Route::post('/procurement/suppliers', [SupplierController::class, 'store'])->middleware('can:procurement.manage')->name('suppliers.store');
    Route::put('/procurement/suppliers/{supplier}', [SupplierController::class, 'update'])->middleware('can:procurement.manage')->name('suppliers.update');
    Route::patch('/procurement/suppliers/{supplier}/deactivate', [SupplierController::class, 'deactivate'])->middleware('can:procurement.manage')->name('suppliers.deactivate');

    Route::get('/procurement/purchase-orders', [PurchaseOrderController::class, 'index'])->middleware('can:procurement.view')->name('purchase-orders.index');
    Route::post('/procurement/purchase-orders', [PurchaseOrderController::class, 'store'])->middleware('can:procurement.manage')->name('purchase-orders.store');
    Route::get('/procurement/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->middleware('can:procurement.view')->name('purchase-orders.show');
    Route::patch('/procurement/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->middleware('can:procurement.approve')->name('purchase-orders.approve');
    Route::patch('/procurement/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->middleware('can:procurement.manage')->name('purchase-orders.cancel');
    Route::post('/procurement/purchase-orders/{purchaseOrder}/goods-receipts', [GoodsReceiptController::class, 'store'])->middleware('can:procurement.receive')->name('goods-receipts.store');

    Route::get('/inventory/vehicles', [VehicleInventoryController::class, 'index'])->middleware('can:inventory.view')->name('inventory.vehicles.index');
    Route::patch('/inventory/vehicles/{vehicle}/transfer', [VehicleInventoryController::class, 'transfer'])->middleware('can:vehicles.move')->name('inventory.vehicles.transfer');
    Route::patch('/inventory/vehicles/{vehicle}/adjust-status', [VehicleInventoryController::class, 'adjustStatus'])->middleware('can:inventory.adjust')->name('inventory.vehicles.adjust-status');
});
