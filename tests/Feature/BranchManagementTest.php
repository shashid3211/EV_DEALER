<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function branchAdminUser(string $email = 'branch-admin@example.test'): User
{
    Permission::findOrCreate('branches.manage', 'web');
    $role = Role::findOrCreate('Branch Administrator', 'web');
    $role->givePermissionTo('branches.manage');

    $user = User::create([
        'name' => 'Branch Administrator',
        'email' => $email,
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

function branchPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Belagavi Main Showroom',
        'code' => 'BEL-MAIN',
        'branch_type' => 'showroom',
        'phone' => '9876543210',
        'email' => 'belagavi@example.test',
        'gstin' => null,
        'address_line_1' => 'Main Road',
        'address_line_2' => null,
        'city' => 'Belagavi',
        'district' => 'Belagavi',
        'state' => 'Karnataka',
        'postal_code' => '590001',
        'country_code' => 'IN',
    ], $overrides);
}

it('requires branch management permission to view branches', function () {
    $user = User::create([
        'name' => 'Regular Staff',
        'email' => 'regular@example.test',
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ]);

    $this->actingAs($user)->get('/administration/branches')->assertForbidden();
});

it('allows authorized administrators to create and update branches', function () {
    $admin = branchAdminUser();

    $this->actingAs($admin)->post('/administration/branches', branchPayload())
        ->assertSessionHasNoErrors();

    $branch = Branch::where('code', 'BEL-MAIN')->firstOrFail();
    expect($branch->name)->toBe('Belagavi Main Showroom');

    $this->actingAs($admin)->put("/administration/branches/{$branch->id}", branchPayload([
        'name' => 'Belagavi City Showroom',
        'code' => 'BEL-CITY',
    ]))->assertSessionHasNoErrors();

    expect($branch->fresh()->name)->toBe('Belagavi City Showroom')
        ->and($branch->fresh()->code)->toBe('BEL-CITY');
});

it('rejects duplicate branch codes', function () {
    $admin = branchAdminUser();
    Branch::create(branchPayload());

    $this->actingAs($admin)->post('/administration/branches', branchPayload([
        'name' => 'Second showroom',
    ]))->assertSessionHasErrors('code');
});

it('assigns multiple users and a single default user to a branch', function () {
    $admin = branchAdminUser();
    $first = User::create([
        'name' => 'Sales One', 'email' => 'sales1@example.test',
        'password' => Hash::make('StrongPassword!2026'), 'is_active' => true,
    ]);
    $second = User::create([
        'name' => 'Sales Two', 'email' => 'sales2@example.test',
        'password' => Hash::make('StrongPassword!2026'), 'is_active' => true,
    ]);
    $branch = Branch::create(branchPayload());

    $this->actingAs($admin)->put("/administration/branches/{$branch->id}/users", [
        'user_ids' => [$first->id, $second->id],
        'primary_user_id' => $second->id,
    ])->assertSessionHasNoErrors();

    expect($branch->fresh()->users)->toHaveCount(2)
        ->and($second->fresh()->default_branch_id)->toBe($branch->id)
        ->and($first->fresh()->default_branch_id)->toBeNull();
});

it('can deactivate and reactivate a branch without deleting it', function () {
    $admin = branchAdminUser();
    $branch = Branch::create(branchPayload());

    $this->actingAs($admin)->patch("/administration/branches/{$branch->id}/toggle-active")
        ->assertSessionHasNoErrors();
    expect($branch->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->patch("/administration/branches/{$branch->id}/toggle-active")
        ->assertSessionHasNoErrors();
    expect($branch->fresh()->is_active)->toBeTrue();
});
