<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class OperationalRbacMatrixSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = [
            'dashboard.view',
            'customers.view', 'customers.create', 'customers.update',
            'leads.view', 'leads.create', 'leads.update', 'leads.assign',
            'catalogue.view', 'catalogue.manage',
            'vehicles.view', 'vehicles.create', 'vehicles.move', 'vehicles.update',
            'sales.view', 'sales.create', 'sales.allocate', 'sales.cancel', 'sales.discount.approve',
            'procurement.view', 'procurement.manage', 'procurement.approve', 'procurement.receive',
            'inventory.view', 'inventory.adjust',
            'test-rides.view', 'test-rides.manage',
            'delivery.pdi.view', 'delivery.pdi.manage', 'delivery.pdi.approve',
            'sales-invoices.view', 'sales-invoices.issue', 'sales-invoices.collect',
            'delivery.view', 'delivery.manage', 'delivery.complete',
            'service.appointments.view', 'service.appointments.manage',
            'service.job-cards.view', 'service.job-cards.create', 'service.job-cards.diagnose',
            'service.job-cards.assign', 'service.job-cards.progress', 'service.job-cards.qc',
            'service.job-cards.qc-approve', 'service.job-cards.close',
            'service.estimates.manage', 'service.estimates.approve', 'service.parts.issue',
            'service.invoices.view', 'service.invoices.issue', 'service.invoices.collect',
            'components.view', 'components.manage', 'components.install', 'components.remove',
            'battery-diagnostics.view', 'battery-diagnostics.create',
            'warranty.claims.view', 'warranty.claims.create', 'warranty.claims.submit',
            'warranty.claims.approve', 'warranty.claims.settle',
            'warranty.policies.view', 'warranty.policies.manage',
            'parts.locations.view', 'parts.locations.manage', 'parts.catalogue.manage',
            'parts.stock.view', 'parts.stock.adjust', 'parts.reservations.manage',
            'parts.transfers.manage', 'parts.transfers.receive',
            'parts.stock-counts.manage', 'parts.stock-counts.approve',
            'parts.supplier-returns.manage',
            'support.tickets.view', 'support.tickets.create', 'support.tickets.assign',
            'support.tickets.reply', 'support.tickets.internal-note', 'support.tickets.manage',
            'customers.communications.view', 'customers.communications.create',
            'service.reminders.view', 'service.reminders.manage',
            'customers.feedback.view', 'customers.feedback.create', 'customers.feedback.review',
            'notifications.templates.view', 'notifications.templates.manage',
            'notifications.preferences.view', 'notifications.preferences.manage',
            'notifications.logs.view', 'notifications.logs.retry', 'notifications.logs.cancel',
            'notifications.send',
            'reports.operational.view', 'reports.operational.export',
            'settings.manage', 'users.manage', 'branches.manage', 'audit.view',
        ];

        foreach (array_unique($all) as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $grants = [
            'Owner' => $all,
            'Showroom Manager' => array_values(array_diff($all, ['users.manage', 'settings.manage', 'audit.view'])),
            'Sales Executive' => [
                'dashboard.view', 'customers.view', 'customers.create', 'customers.update',
                'leads.view', 'leads.create', 'leads.update', 'test-rides.view', 'test-rides.manage',
                'catalogue.view', 'vehicles.view', 'sales.view', 'sales.create',
                'sales-invoices.view', 'delivery.pdi.view', 'delivery.view',
                'reports.operational.view',
                'support.tickets.view', 'support.tickets.create', 'support.tickets.reply',
                'customers.communications.view', 'customers.communications.create',
                'customers.feedback.view', 'customers.feedback.create',
            ],
            'Purchase Manager' => [
                'dashboard.view', 'procurement.view', 'procurement.manage', 'procurement.approve',
                'procurement.receive', 'inventory.view', 'vehicles.view',
                'parts.locations.view', 'parts.stock.view', 'parts.stock.adjust',
                'parts.transfers.manage', 'parts.transfers.receive',
                'parts.stock-counts.manage', 'parts.stock-counts.approve',
                'parts.supplier-returns.manage', 'reports.operational.view', 'reports.operational.export',
            ],
            'Store Manager' => [
                'dashboard.view', 'catalogue.view', 'catalogue.manage',
                'vehicles.view', 'vehicles.create', 'vehicles.update', 'vehicles.move',
                'procurement.view', 'procurement.receive', 'inventory.view', 'inventory.adjust',
                'parts.locations.view', 'parts.locations.manage', 'parts.catalogue.manage',
                'parts.stock.view', 'parts.stock.adjust', 'parts.reservations.manage',
                'parts.transfers.manage', 'parts.transfers.receive',
                'parts.stock-counts.manage', 'parts.stock-counts.approve',
                'parts.supplier-returns.manage', 'reports.operational.view',
            ],
            'Service Manager' => [
                'dashboard.view', 'customers.view', 'vehicles.view',
                'service.appointments.view', 'service.appointments.manage',
                'service.job-cards.view', 'service.job-cards.create', 'service.job-cards.diagnose',
                'service.job-cards.assign', 'service.job-cards.progress', 'service.job-cards.qc',
                'service.job-cards.qc-approve', 'service.job-cards.close',
                'service.estimates.manage', 'service.estimates.approve', 'service.parts.issue',
                'service.invoices.view', 'service.invoices.issue', 'service.invoices.collect',
                'components.view', 'components.manage', 'components.install', 'components.remove',
                'battery-diagnostics.view', 'battery-diagnostics.create',
                'warranty.claims.view', 'warranty.claims.create', 'warranty.claims.submit',
                'warranty.claims.approve', 'warranty.claims.settle',
                'warranty.policies.view', 'warranty.policies.manage',
                'parts.locations.view', 'parts.stock.view', 'parts.reservations.manage',
                'delivery.pdi.view', 'delivery.pdi.manage',
                'support.tickets.view', 'support.tickets.create', 'support.tickets.assign',
                'support.tickets.reply', 'support.tickets.internal-note', 'support.tickets.manage',
                'customers.communications.view', 'customers.communications.create',
                'service.reminders.view', 'service.reminders.manage',
                'customers.feedback.view', 'customers.feedback.review',
                'notifications.preferences.view', 'notifications.logs.view', 'notifications.send',
                'reports.operational.view', 'reports.operational.export',
            ],
            'Service Advisor' => [
                'dashboard.view', 'customers.view', 'vehicles.view',
                'service.appointments.view', 'service.appointments.manage',
                'service.job-cards.view', 'service.job-cards.create', 'service.job-cards.diagnose',
                'service.job-cards.close', 'service.estimates.manage', 'service.estimates.approve',
                'service.invoices.view', 'service.invoices.issue', 'service.invoices.collect',
                'parts.stock.view', 'parts.reservations.manage',
                'support.tickets.view', 'support.tickets.create', 'support.tickets.reply',
                'customers.communications.view', 'customers.communications.create',
                'service.reminders.view', 'service.reminders.manage',
                'customers.feedback.view', 'customers.feedback.create',
            ],
            'Technician' => [
                'dashboard.view', 'vehicles.view', 'service.job-cards.view',
                'service.job-cards.diagnose', 'service.job-cards.progress', 'service.parts.issue',
                'components.view', 'components.install', 'components.remove',
                'battery-diagnostics.view', 'battery-diagnostics.create',
                'parts.stock.view', 'parts.reservations.manage',
            ],
            'Warranty Executive' => [
                'dashboard.view', 'vehicles.view', 'components.view',
                'battery-diagnostics.view', 'battery-diagnostics.create',
                'warranty.claims.view', 'warranty.claims.create', 'warranty.claims.submit',
                'warranty.policies.view', 'reports.operational.view',
            ],
            'Customer Support' => [
                'dashboard.view', 'customers.view', 'vehicles.view',
                'support.tickets.view', 'support.tickets.create', 'support.tickets.assign',
                'support.tickets.reply', 'support.tickets.internal-note', 'support.tickets.manage',
                'customers.communications.view', 'customers.communications.create',
                'service.reminders.view', 'service.reminders.manage',
                'customers.feedback.view', 'customers.feedback.create', 'customers.feedback.review',
                'notifications.preferences.view', 'notifications.preferences.manage',
                'notifications.logs.view', 'notifications.logs.retry', 'notifications.send',
            ],
            'Accountant' => [
                'dashboard.view', 'sales-invoices.view', 'sales-invoices.issue', 'sales-invoices.collect',
                'service.invoices.view', 'service.invoices.collect',
                'procurement.view', 'reports.operational.view', 'reports.operational.export',
            ],
        ];

        foreach ($grants as $roleName => $permissions) {
            Role::findOrCreate($roleName, 'web')->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
