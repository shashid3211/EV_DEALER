<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CustomerSupportPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'support.tickets.view', 'support.tickets.create', 'support.tickets.assign',
            'support.tickets.reply', 'support.tickets.internal-note', 'support.tickets.manage',
            'customers.communications.view', 'customers.communications.create',
            'service.reminders.view', 'service.reminders.manage',
            'customers.feedback.view', 'customers.feedback.create', 'customers.feedback.review',
            'notifications.templates.view', 'notifications.templates.manage',
            'notifications.preferences.view', 'notifications.preferences.manage',
            'notifications.logs.view', 'notifications.logs.retry', 'notifications.logs.cancel',
            'notifications.send',
        ];
        foreach ($permissions as $name) Permission::findOrCreate($name, 'web');

        Role::findByName('Owner', 'web')->givePermissionTo($permissions);
        Role::findByName('Showroom Manager', 'web')->givePermissionTo($permissions);
        Role::findByName('Customer Support', 'web')->givePermissionTo([
            'support.tickets.view', 'support.tickets.create', 'support.tickets.assign',
            'support.tickets.reply', 'support.tickets.internal-note', 'support.tickets.manage',
            'customers.communications.view', 'customers.communications.create',
            'service.reminders.view', 'service.reminders.manage',
            'customers.feedback.view', 'customers.feedback.create', 'customers.feedback.review',
            'notifications.preferences.view', 'notifications.logs.view',
            'notifications.logs.retry', 'notifications.send',
        ]);
        Role::findByName('Service Manager', 'web')->givePermissionTo([
            'support.tickets.view', 'support.tickets.create', 'support.tickets.assign',
            'support.tickets.reply', 'support.tickets.internal-note', 'support.tickets.manage',
            'customers.communications.view', 'customers.communications.create',
            'service.reminders.view', 'service.reminders.manage',
            'customers.feedback.view', 'customers.feedback.review',
            'notifications.preferences.view', 'notifications.logs.view',
            'notifications.logs.retry', 'notifications.send',
        ]);
        Role::findByName('Service Advisor', 'web')->givePermissionTo([
            'support.tickets.view', 'support.tickets.create', 'support.tickets.reply',
            'customers.communications.view', 'customers.communications.create',
            'service.reminders.view', 'service.reminders.manage',
            'customers.feedback.view', 'customers.feedback.create',
        ]);

        $this->call(CustomerNotificationTemplateSeeder::class);
    }
}
