<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function userBranchAdmin(): User
{
    Permission::findOrCreate('users.manage', 'web');
    $role = Role::findOrCreate('User Administrator', 'web');
    $role->givePermissionTo('users.manage');

    $admin = User::create([
        'name' => 'User Administrator',
        'email' => 'user-admin@example.test',
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ]);
    $admin->assignRole($role);

    return $admin;
}

function userBranchRecord(string $code, bool $active = true): Branch
{
    return Branch::create([
        'name' => "Branch {$code}",
        'code' => $code,
        'branch_type' => 'showroom',
        'country_code' => 'IN',
        'is_active' => $active,
    ]);
}

function userBranchPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'New Sales Executive',
        'email' => 'sales-exec@example.test',
        'password' => 'StrongPassword!2026',
        'password_confirmation' => 'StrongPassword!2026',
        'role' => 'Sales Executive',
        'branch_ids' => [],
        'default_branch_id' => null,
    ], $overrides);
}

it('creates a user with multiple active branch memberships and a default branch', function () {
    $admin = userBranchAdmin();
    $role = Role::findOrCreate('Sales Executive', 'web');
    $one = userBranchRecord('UB-01');
    $two = userBranchRecord('UB-02');

    $this->actingAs($admin)->post('/administration/users', userBranchPayload([
        'branch_ids' => [$one->id, $two->id],
        'default_branch_id' => $two->id,
    ]))->assertSessionHasNoErrors();

    $user = User::where('email', 'sales-exec@example.test')->firstOrFail();
    expect($user->branches()->pluck('branches.id')->all())->toEqualCanonicalizing([$one->id, $two->id])
        ->and($user->default_branch_id)->toBe($two->id)
        ->and($user->hasRole($role->name))->toBeTrue();
});

it('updates branch memberships and clears the default when it is no longer assigned', function () {
    $admin = userBranchAdmin();
    Role::findOrCreate('Sales Executive', 'web');
    $one = userBranchRecord('UB-03');
    $two = userBranchRecord('UB-04');
    $user = User::create([
        'name' => 'Existing Sales Executive',
        'email' => 'existing-sales@example.test',
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
        'default_branch_id' => $one->id,
    ]);
    $user->branches()->attach([$one->id, $two->id]);

    $this->actingAs($admin)->put("/administration/users/{$user->id}", userBranchPayload([
        'email' => 'existing-sales@example.test',
        'branch_ids' => [$two->id],
        'default_branch_id' => $two->id,
    ]))->assertSessionHasNoErrors();

    expect($user->fresh()->branches()->pluck('branches.id')->all())->toBe([$two->id])
        ->and($user->fresh()->default_branch_id)->toBe($two->id);
});

it('rejects a default branch that is not in the assigned branch list', function () {
    $admin = userBranchAdmin();
    Role::findOrCreate('Sales Executive', 'web');
    $one = userBranchRecord('UB-05');
    $two = userBranchRecord('UB-06');

    $this->actingAs($admin)->post('/administration/users', userBranchPayload([
        'branch_ids' => [$one->id],
        'default_branch_id' => $two->id,
    ]))->assertSessionHasErrors('default_branch_id');

    expect(User::where('email', 'sales-exec@example.test')->exists())->toBeFalse();
});

it('rejects inactive branches in user assignments', function () {
    $admin = userBranchAdmin();
    Role::findOrCreate('Sales Executive', 'web');
    $inactive = userBranchRecord('UB-07', false);

    $this->actingAs($admin)->post('/administration/users', userBranchPayload([
        'branch_ids' => [$inactive->id],
        'default_branch_id' => $inactive->id,
    ]))->assertSessionHasErrors('branch_ids.0');
});


it('prevents a non-owner user administrator from granting the Owner role on creation', function () {
    $admin = userBranchAdmin();
    Role::findOrCreate('Owner', 'web');

    $this->actingAs($admin)->post('/administration/users', userBranchPayload([
        'email' => 'unauthorized-owner@example.test',
        'role' => 'Owner',
    ]))->assertForbidden();

    expect(User::where('email', 'unauthorized-owner@example.test')->exists())->toBeFalse();
});

it('prevents a non-owner user administrator from promoting an account to Owner', function () {
    $admin = userBranchAdmin();
    Role::findOrCreate('Sales Executive', 'web');
    Role::findOrCreate('Owner', 'web');
    $user = User::create([
        'name' => 'Ordinary Staff',
        'email' => 'ordinary-staff@example.test',
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ]);
    $user->assignRole('Sales Executive');

    $this->actingAs($admin)->put("/administration/users/{$user->id}", userBranchPayload([
        'email' => 'ordinary-staff@example.test',
        'role' => 'Owner',
    ]))->assertForbidden();

    expect($user->fresh()->hasRole('Owner'))->toBeFalse();
});

it('allows an existing Owner to grant the Owner role', function () {
    Permission::findOrCreate('users.manage', 'web');
    $ownerRole = Role::findOrCreate('Owner', 'web');
    $ownerRole->givePermissionTo('users.manage');
    Role::findOrCreate('Sales Executive', 'web');

    $owner = User::create([
        'name' => 'Existing Owner',
        'email' => 'existing-owner@example.test',
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ]);
    $owner->assignRole($ownerRole);

    $this->actingAs($owner)->post('/administration/users', userBranchPayload([
        'email' => 'new-owner@example.test',
        'role' => 'Owner',
    ]))->assertSessionHasNoErrors();

    expect(User::where('email', 'new-owner@example.test')->firstOrFail()->hasRole('Owner'))->toBeTrue();
});
