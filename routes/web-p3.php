<?php

use App\Http\Controllers\LeadController;
use App\Http\Controllers\TestRideController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/crm/leads', [LeadController::class, 'index'])->middleware('can:leads.view')->name('leads.index');
    Route::post('/crm/leads', [LeadController::class, 'store'])->middleware('can:leads.create')->name('leads.store');
    Route::get('/crm/leads/{lead}', [LeadController::class, 'show'])->middleware('can:leads.view')->name('leads.show');
    Route::patch('/crm/leads/{lead}/status', [LeadController::class, 'updateStatus'])->middleware('can:leads.update')->name('leads.status');
    Route::patch('/crm/leads/{lead}/assign', [LeadController::class, 'assign'])->middleware('can:leads.assign')->name('leads.assign');
    Route::post('/crm/leads/{lead}/activities', [LeadController::class, 'addActivity'])->middleware('can:leads.update')->name('leads.activities.store');
    Route::patch('/crm/leads/{lead}/activities/{activity}/complete', [LeadController::class, 'completeActivity'])->middleware('can:leads.update')->name('leads.activities.complete');

    Route::get('/crm/test-rides', [TestRideController::class, 'index'])->middleware('can:test-rides.view')->name('test-rides.index');
    Route::post('/crm/test-rides', [TestRideController::class, 'store'])->middleware('can:test-rides.manage')->name('test-rides.store');
    Route::patch('/crm/test-rides/{testRide}/outcome', [TestRideController::class, 'recordOutcome'])->middleware('can:test-rides.manage')->name('test-rides.outcome');
});
