<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'customers.view', 'customers.create', 'customers.update', 'customers.delete',
            'leads.view', 'leads.create', 'leads.update', 'leads.assign',
            'catalogue.view', 'catalogue.manage',
            'vehicles.view', 'vehicles.create', 'vehicles.update', 'vehicles.move',
            'sales.view', 'sales.create', 'sales.discount.approve',
            'procurement.view', 'procurement.manage',
            'service.view', 'service.manage', 'service.close',
            'inventory.view', 'inventory.adjust', 'inventory.approve',
            'warranty.view', 'warranty.manage',
            'reports.view', 'audit.view', 'settings.manage', 'users.manage',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Create every operational role before phase-specific permission seeders grant access.
        foreach ([
            'Owner', 'Showroom Manager', 'Sales Executive', 'Store Manager',
            'Service Manager', 'Service Advisor', 'Technician', 'Customer Support',
            'Warranty Executive', 'Purchase Manager', 'Accountant',
        ] as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        $owner = Role::findOrCreate('Owner', 'web');
        $owner->syncPermissions($permissions);

        $manager = Role::findOrCreate('Showroom Manager', 'web');
        $manager->syncPermissions(array_values(array_diff($permissions, [
            'settings.manage', 'users.manage', 'audit.view',
        ])));

        $sales = Role::findOrCreate('Sales Executive', 'web');
        $sales->syncPermissions([
            'dashboard.view', 'customers.view', 'customers.create', 'customers.update',
            'leads.view', 'leads.create', 'leads.update', 'catalogue.view',
            'vehicles.view', 'sales.view', 'sales.create',
        ]);

        $store = Role::findOrCreate('Store Manager', 'web');
        $store->syncPermissions([
            'dashboard.view', 'catalogue.view', 'vehicles.view', 'vehicles.create',
            'vehicles.update', 'vehicles.move', 'inventory.view', 'inventory.adjust',
            'procurement.view', 'procurement.manage',
        ]);

        $service = Role::findOrCreate('Service Manager', 'web');
        $service->syncPermissions([
            'dashboard.view', 'customers.view', 'vehicles.view',
            'service.view', 'service.manage', 'service.close',
            'inventory.view', 'warranty.view', 'warranty.manage',
        ]);

        // Phase-specific report permissions are granted only after all roles exist.
        $this->call(OperationalReportPermissionSeeder::class);
    }
}
