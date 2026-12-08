<?php

use App\Models\ServiceAppointmentSource;
use App\Models\User;
use Spatie\Permission\Models\Permission;

function appointmentSourceSettingsManager(): User
{
    $permission = Permission::findOrCreate('settings.manage', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    return $user;
}

it('creates and audits a configurable appointment source', function () {
    $user = appointmentSourceSettingsManager();

    $this->actingAs($user)->post(route('settings.appointment-sources.store'), [
        'name' => 'Dealer Event',
        'code' => 'dealer_event',
    ])->assertRedirect();

    $this->assertDatabaseHas('service_appointment_sources', [
        'name' => 'Dealer Event',
        'code' => 'dealer_event',
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('audit_logs', ['event' => 'service_appointment_source.created']);
});

it('updates and deactivates appointment sources without deleting historical codes', function () {
    $user = appointmentSourceSettingsManager();
    $source = ServiceAppointmentSource::create([
        'name' => 'Phone',
        'code' => 'phone_test',
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('settings.appointment-sources.update', $source), [
        'name' => 'Call Centre',
        'code' => 'call_centre',
    ])->assertRedirect();

    $this->assertDatabaseHas('service_appointment_sources', [
        'id' => $source->id,
        'name' => 'Call Centre',
        'code' => 'call_centre',
        'is_active' => true,
    ]);

    $this->actingAs($user)->patch(route('settings.appointment-sources.deactivate', $source))
        ->assertRedirect();

    $this->assertDatabaseHas('service_appointment_sources', [
        'id' => $source->id,
        'is_active' => false,
    ]);
});

it('forbids users without settings permission from managing appointment sources', function () {
    $user = User::factory()->create();
    $source = ServiceAppointmentSource::create([
        'name' => 'Website',
        'code' => 'website_test',
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('settings.appointment-sources.update', $source), [
        'name' => 'Changed',
        'code' => 'changed_source',
    ])->assertForbidden();

    $this->assertDatabaseHas('service_appointment_sources', [
        'id' => $source->id,
        'name' => 'Website',
        'is_active' => true,
    ]);
});
