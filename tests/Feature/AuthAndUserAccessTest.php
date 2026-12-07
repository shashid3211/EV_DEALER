<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function authTestUser(array $overrides = []): User
{
    return User::create(array_merge([
        'name' => 'Test Staff',
        'email' => 'staff@example.test',
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ], $overrides));
}

it('redirects unauthenticated users away from operational user administration', function () {
    $this->get('/administration/users')->assertRedirect('/login');
});

it('denies user administration to authenticated users without permission', function () {
    $user = authTestUser();
    $this->actingAs($user)->get('/administration/users')->assertForbidden();
});

it('allows a user with users.manage to access user administration', function () {
    Permission::findOrCreate('users.manage', 'web');
    $role = Role::findOrCreate('Owner', 'web');
    $role->givePermissionTo('users.manage');
    $user = authTestUser(['email' => 'owner@example.test']);
    $user->assignRole($role);

    $this->actingAs($user)->get('/administration/users')->assertOk();
});

it('rejects login for inactive accounts', function () {
    authTestUser(['is_active' => false]);
    $this->post('/login', [
        'email' => 'staff@example.test',
        'password' => 'StrongPassword!2026',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('ends an authenticated session when the account is deactivated', function () {
    $user = authTestUser(['is_active' => false]);
    $this->actingAs($user)->get('/customers')->assertRedirect('/login');
    $this->assertGuest();
});
