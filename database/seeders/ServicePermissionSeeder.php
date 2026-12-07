<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ServicePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'service.appointments.view', 'service.appointments.manage',
            'service.job-cards.view', 'service.job-cards.create',
            'service.job-cards.diagnose', 'service.job-cards.assign',
            'service.job-cards.progress', 'service.job-cards.qc',
            'service.job-cards.qc-approve', 'service.job-cards.close', 'service.estimates.manage',
            'service.estimates.approve', 'service.parts.issue',
            'service.invoices.view', 'service.invoices.issue', 'service.invoices.collect',
        ];
        foreach ($permissions as $permission) Permission::findOrCreate($permission, 'web');

        $grants = [
            'Owner' => $permissions,
            'Showroom Manager' => $permissions,
            'Service Manager' => $permissions,
            'Service Advisor' => [
                'service.appointments.view', 'service.appointments.manage',
                'service.job-cards.view', 'service.job-cards.create', 'service.job-cards.close',
                'service.job-cards.diagnose', 'service.estimates.manage',
                'service.estimates.approve', 'service.invoices.view',
                'service.invoices.issue', 'service.invoices.collect',
            ],
            'Technician' => [
                'service.job-cards.view', 'service.job-cards.progress',
                'service.parts.issue',
            ],
        ];
        foreach ($grants as $role => $perms) {
            $model = Role::findByName($role, 'web');
            $model->givePermissionTo($perms);
        }
    }
}
