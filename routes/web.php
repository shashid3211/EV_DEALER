<?php

use App\\Http\\Controllers\\AuthController;
use App\\Http\\Controllers\\BranchManagementController;
use App\\Http\\Controllers\\CustomerController;
use App\\Http\\Controllers\\MetaWhatsAppWebhookController;
use App\\Http\\Controllers\\PasswordResetController;
use App\\Http\\Controllers\\UserManagementController;
use Illuminate\\Support\\Facades\\Route;

Route::get('/webhooks/meta/whatsapp', [MetaWhatsAppWebhookController::class, 'verify'])
    ->middleware('throttle:30,1')
    ->name('webhooks.meta.whatsapp.verify');
Route::post('/webhooks/meta/whatsapp', [MetaWhatsAppWebhookController::class, 'receive'])
    ->middleware('throttle:120,1')
    ->name('webhooks.meta.whatsapp.receive');

// Application homepage.
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
})->name('home');

// Public authentication endpoints.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

// User administration is protected by a server-side permission check.
Route::middleware(['auth', 'can:users.manage'])->prefix('administration')->name('administration.')->group(function () {
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
    Route::put('/users/{user}/password', [UserManagementController::class, 'resetPassword'])->name('users.password');
});

// Dealership branch administration.
Route::middleware(['auth', 'can:branches.manage'])->prefix('administration/branches')->name('administration.branches.')->group(function () {
    Route::get('/', [BranchManagementController::class, 'index'])->name('index');
    Route::post('/', [BranchManagementController::class, 'store'])->name('store');
    Route::put('/{branch}', [BranchManagementController::class, 'update'])->name('update');
    Route::patch('/{branch}/toggle-active', [BranchManagementController::class, 'toggleActive'])->name('toggle-active');
    Route::put('/{branch}/users', [BranchManagementController::class, 'assignUsers'])->name('users');
});

// Canonical customer routes.
Route::middleware(['auth'])->group(function () {
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('can:customers.view')->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('can:customers.create')->name('customers.store');
});

require __DIR__ . '/web-p1-p2.php';
require __DIR__ . '/web-p3.php';
require __DIR__ . '/web-p4.php';
require __DIR__ . '/web-p5.php';
require __DIR__ . '/web-p6.php';
require __DIR__ . '/web-p7.php';
require __DIR__ . '/web-p8.php';
require __DIR__ . '/web-p9.php';
require __DIR__ . '/web-p10.php';
require __DIR__ . '/web-p11.php';

Route::middleware(['auth'])->get('/dashboard', fn () => redirect()->route('reports.dashboard'))->middleware('can:dashboard.view')->name('dashboard');
