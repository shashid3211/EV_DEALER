<?php

use App\Http\Controllers\OperationalReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [OperationalReportController::class, 'dashboard'])->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/{report}', [OperationalReportController::class, 'show'])->middleware('can:reports.operational.view')->name('show');
    Route::get('/{report}/export', [OperationalReportController::class, 'export'])->middleware('can:reports.operational.export')->name('export');
});
