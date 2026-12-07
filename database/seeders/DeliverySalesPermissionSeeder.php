<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DeliverySalesPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'delivery.pdi.view', 'delivery.pdi.manage', 'delivery.pdi.approve',
            'sales-invoices.view', 'sales-invoices.issue', 'sales-invoices.collect',
            'delivery.view', 'delivery.manage', 'delivery.complete',
        ] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::findByName('Owner', 'web')->givePermissionTo([
            'delivery.pdi.view', 'delivery.pdi.manage', 'delivery.pdi.approve',
            'sales-invoices.view', 'sales-invoices.issue', 'sales-invoices.collect',
            'delivery.view', 'delivery.manage', 'delivery.complete',
        ]);
        Role::findByName('Showroom Manager', 'web')->givePermissionTo([
            'delivery.pdi.view', 'delivery.pdi.manage', 'delivery.pdi.approve',
            'sales-invoices.view', 'sales-invoices.issue', 'sales-invoices.collect',
            'delivery.view', 'delivery.manage', 'delivery.complete',
        ]);
        Role::findByName('Service Manager', 'web')->givePermissionTo([
            'delivery.pdi.view', 'delivery.pdi.manage',
        ]);
    }
}
