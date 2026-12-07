<?php

use App\Models\Customer;
use App\Models\User;
use Spatie\Permission\Models\Permission;

it('requires leads.create permission to capture a lead', function () {
    $user = User::factory()->create();
    $customer = Customer::create([
        'customer_code' => 'CUS-TEST-01',
        'customer_type' => 'individual',
        'first_name' => 'Ravi',
        'phone' => '9876543210',
        'is_active' => true,
    ]);

    $this->actingAs($user)->post(route('leads.store'), [
        'customer_id' => $customer->id,
        'source' => 'walk_in',
    ])->assertForbidden();
});

it('captures a lead when the user has permission', function () {
    $permission = Permission::findOrCreate('leads.create', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    $customer = Customer::create([
        'customer_code' => 'CUS-TEST-02',
        'customer_type' => 'individual',
        'first_name' => 'Meera',
        'phone' => '9876543211',
        'is_active' => true,
    ]);

    $this->actingAs($user)->post(route('leads.store'), [
        'customer_id' => $customer->id,
        'source' => 'referral',
    ])->assertRedirect();

    $this->assertDatabaseHas('leads', [
        'customer_id' => $customer->id,
        'status' => 'new',
    ]);
});
