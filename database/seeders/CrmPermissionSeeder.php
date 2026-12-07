<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class CrmPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'test-rides.view',
            'test-rides.manage',
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Add these to existing Sales Executive role in the integrated seeder.
        $sales = \Spatie\Permission\Models\Role::findByName('Sales Executive', 'web');
        $sales->givePermissionTo([
            'test-rides.view', 'test-rides.manage',
        ]);
    }
}
