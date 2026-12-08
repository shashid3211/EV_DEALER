<?php

namespace App\Services;

use App\Enums\VehicleStatus;
use App\Models\StockLocation;
use App\Models\Vehicle;
use App\Models\VehicleMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VehicleStockTransferService
{
    public function transfer(int $vehicleId, int $destinationLocationId, int $actorId, string $reason): VehicleMovement
    {
        return DB::transaction(function () use ($vehicleId, $destinationLocationId, $actorId, $reason) {
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($vehicleId);

            if ($vehicle->status !== VehicleStatus::IN_STOCK) {
                throw ValidationException::withMessages([
                    'vehicle' => 'Only vehicles currently in stock can be transferred.',
                ]);
            }

            $destination = StockLocation::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($destinationLocationId);

            if (! $destination) {
                throw ValidationException::withMessages([
                    'destination_location_id' => 'Select an active destination stock location.',
                ]);
            }

            if ((int) $vehicle->stock_location_id === (int) $destination->id) {
                throw ValidationException::withMessages([
                    'destination_location_id' => 'The vehicle is already at this stock location.',
                ]);
            }

            $sourceLocationId = $vehicle->stock_location_id;
            $vehicle->forceFill(['stock_location_id' => $destination->id])->save();

            return VehicleMovement::create([
                'vehicle_id' => $vehicle->id,
                'from_location_id' => $sourceLocationId,
                'to_location_id' => $destination->id,
                'movement_type' => 'stock_transfer',
                'moved_at' => now(),
                'moved_by' => $actorId,
                'notes' => $reason,
            ]);
        });
    }
}
