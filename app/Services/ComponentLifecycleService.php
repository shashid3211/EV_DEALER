<?php
namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehicleComponent;
use App\Models\VehicleComponentInstallation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ComponentLifecycleService
{
    public function install(
        int $vehicleId,
        int $componentId,
        string $role,
        float $odometer,
        int $userId,
        ?int $jobCardId = null,
    ): VehicleComponentInstallation {
        return DB::transaction(function () use ($vehicleId, $componentId, $role, $odometer, $userId, $jobCardId) {
            $vehicle = Vehicle::with('variant.vehicleModel')->lockForUpdate()->findOrFail($vehicleId);
            $component = VehicleComponent::query()->lockForUpdate()->findOrFail($componentId);

            if (! in_array($role, ['battery', 'motor', 'controller', 'charger', 'display', 'other'], true)) {
                throw ValidationException::withMessages(['component_role' => 'Unsupported component role.']);
            }

            $roleCompatible = $component->component_type === $role
                || ($role === 'other' && $component->component_type === 'other');
            if (! $roleCompatible) {
                throw ValidationException::withMessages(['component_id' => 'Component type does not match installation role.']);
            }

            if ($component->status !== 'available') {
                throw ValidationException::withMessages(['component_id' => 'Component is not available for installation.']);
            }
            $vehicleBrandId = $vehicle->variant?->vehicleModel?->brand_id;
            if ($component->brand_id !== null && $vehicleBrandId !== null
                && (int) $component->brand_id !== (int) $vehicleBrandId) {
                throw ValidationException::withMessages(['component_id' => 'Component brand is not compatible with this vehicle brand.']);
            }

            $existing = VehicleComponentInstallation::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('component_role', $role)
                ->where('is_current', true)
                ->lockForUpdate()->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'component_role' => 'Remove the currently installed component before installing a replacement.',
                ]);
            }

            $installation = VehicleComponentInstallation::create([
                'vehicle_id' => $vehicle->id,
                // P0's canonical history table retains these NOT NULL legacy columns.
                // Populate them while the structured component registry is authoritative.
                'component_type' => $component->component_type,
                'component_serial_number' => $component->serial_number,
                'manufacturer' => null,
                'vehicle_component_id' => $component->id,
                'component_role' => $role,
                'installed_at' => now()->toDateString(),
                'installed_odometer_km' => $odometer,
                'installation_reason' => $jobCardId ? 'service_replacement' : 'initial_installation',
                'installed_by' => $userId,
                'service_job_card_id' => $jobCardId,
                'is_current' => true,
            ]);

            $component->update(['status' => 'installed']);

            return $installation;
        });
    }

    public function remove(int $installationId, float $odometer, string $reason, int $userId): VehicleComponentInstallation
    {
        return DB::transaction(function () use ($installationId, $odometer, $reason, $userId) {
            $installation = VehicleComponentInstallation::query()->lockForUpdate()->findOrFail($installationId);
            if (! $installation->is_current) {
                throw ValidationException::withMessages(['installation' => 'Component is not currently installed.']);
            }
            if ($odometer < (float) $installation->installed_odometer_km) {
                throw ValidationException::withMessages(['odometer_km' => 'Removal odometer cannot be lower than installation odometer.']);
            }

            $installation->update([
                'removed_at' => now(),
                'removed_odometer_km' => $odometer,
                'removal_reason' => $reason,
                'removed_by' => $userId,
                'is_current' => false,
            ]);

            $installation->component()->update(['status' => 'removed']);

            return $installation->refresh();
        });
    }
}
