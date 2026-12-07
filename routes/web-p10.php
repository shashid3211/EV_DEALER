<?php

use App\Http\Controllers\CustomerCommunicationController;
use App\Http\Controllers\CustomerFeedbackController;
use App\Http\Controllers\ServiceReminderController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\NotificationTemplateController;
use App\Http\Controllers\CustomerNotificationPreferenceController;
use App\Http\Controllers\CustomerNotificationLogController;
use App\Http\Controllers\CustomerNotificationSendController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/support/tickets', [SupportTicketController::class, 'index'])->middleware('can:support.tickets.view')->name('support.tickets.index');
    Route::post('/support/tickets', [SupportTicketController::class, 'store'])->middleware('can:support.tickets.create')->name('support.tickets.store');
    Route::get('/support/tickets/{ticket}', [SupportTicketController::class, 'show'])->middleware('can:support.tickets.view')->name('support.tickets.show');
    Route::patch('/support/tickets/{ticket}/assign', [SupportTicketController::class, 'assign'])->middleware('can:support.tickets.assign')->name('support.tickets.assign');
    Route::post('/support/tickets/{ticket}/messages', [SupportTicketController::class, 'message'])->middleware('can:support.tickets.reply')->name('support.tickets.messages.store');
    Route::patch('/support/tickets/{ticket}/status', [SupportTicketController::class, 'transition'])->middleware('can:support.tickets.manage')->name('support.tickets.status');

    Route::get('/customers/{customer}/communications', [CustomerCommunicationController::class, 'index'])->middleware('can:customers.communications.view')->name('customers.communications.index');
    Route::post('/customers/{customer}/communications', [CustomerCommunicationController::class, 'store'])->middleware('can:customers.communications.create')->name('customers.communications.store');

    Route::get('/service/reminders', [ServiceReminderController::class, 'index'])->middleware('can:service.reminders.view')->name('service.reminders.index');
    Route::post('/service/reminders', [ServiceReminderController::class, 'store'])->middleware('can:service.reminders.manage')->name('service.reminders.store');
    Route::patch('/service/reminders/{reminder}/complete', [ServiceReminderController::class, 'complete'])->middleware('can:service.reminders.manage')->name('service.reminders.complete');

    Route::get('/customer-feedback', [CustomerFeedbackController::class, 'index'])->middleware('can:customers.feedback.view')->name('customers.feedback.index');
    Route::post('/customer-feedback', [CustomerFeedbackController::class, 'store'])->middleware('can:customers.feedback.create')->name('customers.feedback.store');
    Route::patch('/customer-feedback/{feedback}/review', [CustomerFeedbackController::class, 'review'])->middleware('can:customers.feedback.review')->name('customers.feedback.review');

    Route::get('/notifications/templates', [NotificationTemplateController::class, 'index'])->middleware('can:notifications.templates.view')->name('notifications.templates.index');
    Route::post('/notifications/templates', [NotificationTemplateController::class, 'store'])->middleware('can:notifications.templates.manage')->name('notifications.templates.store');
    Route::put('/notifications/templates/{template}', [NotificationTemplateController::class, 'update'])->middleware('can:notifications.templates.manage')->name('notifications.templates.update');
    Route::patch('/notifications/templates/{template}/toggle', [NotificationTemplateController::class, 'toggle'])->middleware('can:notifications.templates.manage')->name('notifications.templates.toggle');

    Route::get('/notifications/preferences', [CustomerNotificationPreferenceController::class, 'index'])->middleware('can:notifications.preferences.view')->name('notifications.preferences.index');
    Route::post('/notifications/preferences', [CustomerNotificationPreferenceController::class, 'store'])->middleware('can:notifications.preferences.manage')->name('notifications.preferences.store');
    Route::get('/notifications/logs', [CustomerNotificationLogController::class, 'index'])->middleware('can:notifications.logs.view')->name('notifications.logs.index');
    Route::patch('/notifications/logs/{notification}/retry', [CustomerNotificationLogController::class, 'retry'])->middleware('can:notifications.logs.retry')->name('notifications.logs.retry');
    Route::patch('/notifications/logs/{notification}/cancel', [CustomerNotificationLogController::class, 'cancel'])->middleware('can:notifications.logs.cancel')->name('notifications.logs.cancel');
    Route::get('/notifications/compose', [CustomerNotificationSendController::class, 'index'])->middleware('can:notifications.send')->name('notifications.compose');
    Route::post('/notifications/send', [CustomerNotificationSendController::class, 'store'])->middleware('can:notifications.send')->name('notifications.send');
});
