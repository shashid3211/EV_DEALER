<?php

use App\Http\Controllers\BatteryDiagnosticController;
use App\Http\Controllers\VehicleComponentController;
use App\Http\Controllers\WarrantyClaimController;
use App\Http\Controllers\WarrantyPolicyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/components', [VehicleComponentController::class, 'index'])->middleware('can:components.view')->name('components.index');
    Route::post('/components', [VehicleComponentController::class, 'store'])->middleware('can:components.manage')->name('components.store');
    Route::post('/vehicles/{vehicle}/components/install', [VehicleComponentController::class, 'install'])->middleware('can:components.install')->name('components.install');
    Route::patch('/component-installations/{installation}/remove', [VehicleComponentController::class, 'remove'])->middleware('can:components.remove')->name('components.remove');
    Route::get('/vehicles/{vehicle}/component-history', [VehicleComponentController::class, 'vehicleHistory'])->middleware('can:components.view')->name('components.vehicle-history');

    Route::get('/vehicles/{vehicle}/battery-diagnostics', [BatteryDiagnosticController::class, 'index'])->middleware('can:battery-diagnostics.view')->name('battery-diagnostics.index');
    Route::post('/vehicles/{vehicle}/battery-diagnostics', [BatteryDiagnosticController::class, 'store'])->middleware('can:battery-diagnostics.create')->name('battery-diagnostics.store');
    Route::get('/vehicles/{vehicle}/battery-diagnostics/{diagnostic}/report/pdf', [BatteryDiagnosticController::class, 'downloadReport'])->middleware('can:battery-diagnostics.view')->name('battery-diagnostics.report.pdf');
    Route::post('/vehicles/{vehicle}/battery-diagnostics/{diagnostic}/report/whatsapp', [BatteryDiagnosticController::class, 'sendReportViaWhatsApp'])->middleware('can:battery-diagnostics.view')->name('battery-diagnostics.report.whatsapp');

    Route::get('/warranty/policies', [WarrantyPolicyController::class, 'index'])->middleware('can:warranty.policies.view')->name('warranty.policies.index');
    Route::post('/warranty/policies', [WarrantyPolicyController::class, 'store'])->middleware('can:warranty.policies.manage')->name('warranty.policies.store');
    Route::put('/warranty/policies/{policy}', [WarrantyPolicyController::class, 'update'])->middleware('can:warranty.policies.manage')->name('warranty.policies.update');
    Route::patch('/warranty/policies/{policy}/toggle', [WarrantyPolicyController::class, 'toggle'])->middleware('can:warranty.policies.manage')->name('warranty.policies.toggle');

    Route::get('/warranty/claims', [WarrantyClaimController::class, 'index'])->middleware('can:warranty.claims.view')->name('warranty.claims.index');
    Route::post('/warranty/claims', [WarrantyClaimController::class, 'store'])->middleware('can:warranty.claims.create')->name('warranty.claims.store');
    Route::post('/warranty/claims/{claim}/documents', [WarrantyClaimController::class, 'uploadDocument'])->middleware('can:warranty.claims.create')->name('warranty.claims.documents.store');
    Route::get('/warranty/claim-documents/{document}', [WarrantyClaimController::class, 'downloadDocument'])->middleware('can:warranty.claims.view')->name('warranty.claims.documents.download');
    Route::patch('/warranty/claims/{claim}/submit', [WarrantyClaimController::class, 'submit'])->middleware('can:warranty.claims.submit')->name('warranty.claims.submit');
    Route::patch('/warranty/claims/{claim}/oem-decision', [WarrantyClaimController::class, 'recordOemDecision'])->middleware('can:warranty.claims.approve')->name('warranty.claims.oem-decision');
    Route::patch('/warranty/claims/{claim}/settlement', [WarrantyClaimController::class, 'recordSettlement'])->middleware('can:warranty.claims.settle')->name('warranty.claims.settlement');
});
