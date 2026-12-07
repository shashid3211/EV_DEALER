<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function relationshipSecurityUser(string $email, array $permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }
    $role = Role::findOrCreate('Relationship Security Tester', 'web');
    $role->syncPermissions($permissions);
    $user = User::create([
        'name' => 'Relationship Security Tester',
        'email' => $email,
        'password' => Hash::make('StrongPassword!2026'),
        'is_active' => true,
    ]);
    $user->assignRole($role);
    return $user;
}

function relationshipSecurityFixture(): array
{
    $now = now();
    $brandId = DB::table('brands')->insertGetId([
        'name' => 'Test EV Brand', 'code' => 'TEVB', 'is_active' => true,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $modelId = DB::table('vehicle_models')->insertGetId([
        'brand_id' => $brandId, 'name' => 'Test Model', 'code' => 'TM',
        'vehicle_type' => 'electric_two_wheeler', 'is_active' => true,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $variantId = DB::table('vehicle_variants')->insertGetId([
        'vehicle_model_id' => $modelId, 'name' => 'Base', 'code' => 'BASE',
        'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $customerA = DB::table('customers')->insertGetId([
        'customer_code' => 'CUS-REL-A', 'customer_type' => 'individual',
        'first_name' => 'Customer', 'last_name' => 'A', 'phone' => '9000000001',
        'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $customerB = DB::table('customers')->insertGetId([
        'customer_code' => 'CUS-REL-B', 'customer_type' => 'individual',
        'first_name' => 'Customer', 'last_name' => 'B', 'phone' => '9000000002',
        'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $vehicleId = DB::table('vehicles')->insertGetId([
        'vehicle_variant_id' => $variantId, 'chassis_number' => 'REL-CHASSIS-001',
        'status' => 'delivered', 'current_customer_id' => $customerA,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $jobCardId = DB::table('service_job_cards')->insertGetId([
        'job_card_number' => 'JC-REL-001', 'customer_id' => $customerA,
        'vehicle_id' => $vehicleId, 'odometer_km' => 100,
        'customer_complaint' => 'Test complaint', 'status' => 'received',
        'received_at' => $now, 'created_at' => $now, 'updated_at' => $now,
    ]);
    return compact('customerA', 'customerB', 'vehicleId', 'jobCardId');
}

it('rejects attaching another customers job card to a communication', function () {
    $ids = relationshipSecurityFixture();
    $user = relationshipSecurityUser('communication-idor@example.test', ['customers.communications.create']);

    $this->actingAs($user)->post("/customers/{$ids['customerB']}/communications", [
        'service_job_card_id' => $ids['jobCardId'],
        'direction' => 'outbound', 'channel' => 'phone',
        'body' => 'Attempted cross-customer reference',
        'occurred_at' => now()->toDateTimeString(),
    ])->assertSessionHasErrors();

    expect(DB::table('customer_communications')->count())->toBe(0);
});

it('rejects feedback linked to a job card belonging to another customer', function () {
    $ids = relationshipSecurityFixture();
    $user = relationshipSecurityUser('feedback-idor@example.test', ['customers.feedback.create']);

    $this->actingAs($user)->post('/customer-feedback', [
        'customer_id' => $ids['customerB'],
        'service_job_card_id' => $ids['jobCardId'],
        'rating' => 4, 'category' => 'service',
        'comments' => 'Attempted cross-customer reference',
    ])->assertSessionHasErrors();

    expect(DB::table('customer_feedback')->count())->toBe(0);
});

it('rejects feedback that combines a customer vehicle with a different job card vehicle', function () {
    $ids = relationshipSecurityFixture();
    $now = now();
    $secondVehicleId = DB::table('vehicles')->insertGetId([
        'vehicle_variant_id' => DB::table('vehicle_variants')->value('id'),
        'chassis_number' => 'REL-CHASSIS-002', 'status' => 'delivered',
        'current_customer_id' => $ids['customerA'], 'created_at' => $now, 'updated_at' => $now,
    ]);
    $user = relationshipSecurityUser('feedback-vehicle-idor@example.test', ['customers.feedback.create']);

    $this->actingAs($user)->post('/customer-feedback', [
        'customer_id' => $ids['customerA'], 'vehicle_id' => $secondVehicleId,
        'service_job_card_id' => $ids['jobCardId'],
        'rating' => 4, 'category' => 'service',
    ])->assertSessionHasErrors();

    expect(DB::table('customer_feedback')->count())->toBe(0);
});
