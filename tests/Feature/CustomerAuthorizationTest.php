<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;

it('does not allow a user without customer create permission to create customers', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('customers.store'), [
            'customer_type' => 'individual',
            'first_name' => 'Test',
            'phone' => '9999999999',
        ])
        ->assertForbidden();
});

it('allows a user with customer create permission to create a customer', function () {
    $permission = Permission::findOrCreate('customers.create', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    $this->actingAs($user)
        ->post(route('customers.store'), [
            'customer_type' => 'individual',
            'first_name' => 'Asha',
            'last_name' => 'Patil',
            'phone' => '9999999999',
        ])
        ->assertRedirect(route('customers.index'));

    $this->assertDatabaseHas('customers', [
        'first_name' => 'Asha',
        'phone' => '9999999999',
    ]);
});
