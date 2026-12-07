<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function rbacTestUser(string $email, string $roleName, array $permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role = Role::findOrCreate($roleName, 'web');
    $role->syncPermissions($permissions);

    $user = User::create([
        'name' => ucfirst($roleName).' Test',
        'email' => $email,
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

it('denies a technician access to procurement registers', function () {
    $technician = rbacTestUser('tech-rbac@example.test', 'Technician', [
        'dashboard.view', 'service.job-cards.view',
    ]);

    $this->actingAs($technician)
        ->get('/procurement/purchase-orders')
        ->assertForbidden();
});

it('allows a sales executive to enter the CRM lead creation workflow', function () {
    $sales = rbacTestUser('sales-rbac@example.test', 'Sales Executive', [
        'dashboard.view', 'leads.view', 'leads.create',
    ]);

    // Empty payload is expected to fail validation, not authorization.
    $this->actingAs($sales)
        ->post('/crm/leads', [])
        ->assertSessionHasErrors();
});

it('prevents an accountant from adjusting vehicle inventory', function () {
    $accountant = rbacTestUser('accountant-rbac@example.test', 'Accountant', [
        'dashboard.view', 'reports.operational.view',
        'sales-invoices.view', 'sales-invoices.collect',
    ]);

    $this->actingAs($accountant)
        ->get('/inventory/vehicles')
        ->assertForbidden();
});

it('prevents operational report viewers from exporting without export permission', function () {
    $sales = rbacTestUser('report-viewer@example.test', 'Sales Executive', [
        'dashboard.view', 'reports.operational.view',
    ]);

    $this->actingAs($sales)
        ->get('/reports/sales/export')
        ->assertForbidden();
});
