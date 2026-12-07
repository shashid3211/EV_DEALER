<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PartInventoryPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $all = [
            'parts.locations.view', 'parts.locations.manage', 'parts.catalogue.manage',
            'parts.stock.view', 'parts.stock.adjust', 'parts.reservations.manage',
            'parts.transfers.manage', 'parts.transfers.approve', 'parts.transfers.receive',
            'parts.stock-counts.manage', 'parts.stock-counts.approve',
            'parts.supplier-returns.manage',
        ];
        foreach ($all as $name) Permission::findOrCreate($name, 'web');

        Role::findByName('Owner', 'web')->givePermissionTo($all);
        Role::findByName('Showroom Manager', 'web')->givePermissionTo($all);
        Role::findByName('Store Manager', 'web')->givePermissionTo($all);
        Role::findByName('Service Manager', 'web')->givePermissionTo([
            'parts.locations.view', 'parts.stock.view', 'parts.reservations.manage',
        ]);
        Role::findByName('Technician', 'web')->givePermissionTo([
            'parts.stock.view', 'parts.reservations.manage',
        ]);
    }
}
