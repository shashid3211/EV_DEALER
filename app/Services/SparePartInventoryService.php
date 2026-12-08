<?php
namespace App\Services;

use App\Models\PartBin;
use App\Models\PartLocation;
use App\Models\PartStockCount;
use App\Models\PartReservation;
use App\Models\PartStockBalance;
use App\Models\PartStockMovement;
use App\Models\SparePart;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SparePartInventoryService
{
    /**
     * Serialize stock operations against count creation and prevent physical
     * quantity changes while a location is being counted. The count's own
     * approval adjustments are the only permitted movements during that count.
     */
    private function lockLocationForStockOperation(
        int $locationId,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $movementType = null,
    ): PartLocation {
        $location = PartLocation::query()
            ->whereKey($locationId)
            ->where('is_active', true)
            ->lockForUpdate()
            ->firstOrFail();

        $activeCount = PartStockCount::query()
            ->where('part_location_id', $locationId)
            ->where('status', 'counting')
            ->first();

        $isOwnCountAdjustment = $activeCount
            && $referenceType === PartStockCount::class
            && $referenceId === (int) $activeCount->id
            && $movementType === 'stocktake_adjustment';

        if ($activeCount && ! $isOwnCountAdjustment) {
            throw ValidationException::withMessages([
                'part_location_id' => 'Stock movements are paused at this location while physical stock count '.$activeCount->count_number.' is in progress.',
            ]);
        }

        return $location;
    }

    public function move(
        int $partId, int $locationId, ?int $binId, float $delta,
        string $type, int $userId, ?string $referenceType = null,
        ?int $referenceId = null, ?float $unitCost = null, ?string $notes = null,
    ): PartStockMovement {
        if ($delta == 0.0) throw ValidationException::withMessages(['quantity' => 'Movement quantity cannot be zero.']);

        return DB::transaction(function () use ($partId, $locationId, $binId, $delta, $type, $userId, $referenceType, $referenceId, $unitCost, $notes) {
            $this->lockLocationForStockOperation($locationId, $referenceType, $referenceId, $type);
            $part = SparePart::query()->lockForUpdate()->findOrFail($partId);
            if ($binId) {
                PartBin::whereKey($binId)->where('part_location_id', $locationId)
                    ->where('is_active', true)->firstOrFail();
            }

            $balance = PartStockBalance::query()
                ->where('spare_part_id', $partId)
                ->where('part_location_id', $locationId)
                ->where('part_bin_id', $binId)
                ->lockForUpdate()->first();

            if (! $balance) {
                $balance = PartStockBalance::create([
                    'spare_part_id' => $partId, 'part_location_id' => $locationId,
                    'part_bin_id' => $binId, 'quantity_on_hand' => 0, 'quantity_reserved' => 0,
                ]);
            }

            $newQty = round((float) $balance->quantity_on_hand + $delta, 3);
            if ($newQty < (float) $balance->quantity_reserved) {
                throw ValidationException::withMessages(['quantity' => 'Movement would reduce stock below reserved quantity.']);
            }

            $balance->update(['quantity_on_hand' => $newQty]);
            $movement = PartStockMovement::create([
                'movement_number' => app(DocumentNumberService::class)->next('part_stock_movement', 'PSM-'),
                'spare_part_id' => $partId, 'part_location_id' => $locationId,
                'part_bin_id' => $binId, 'movement_type' => $type,
                'quantity_delta' => $delta, 'unit_cost' => $unitCost,
                'reference_type' => $referenceType, 'reference_id' => $referenceId,
                'notes' => $notes, 'created_by' => $userId, 'occurred_at' => now(),
            ]);

            // Rebuild the compatibility cache from the canonical balance table.
            // This avoids drift after imports, stocktakes, transfers or earlier versions.
            $canonicalTotal = (float) PartStockBalance::query()
                ->where('spare_part_id', $partId)->sum('quantity_on_hand');
            $part->update(['available_quantity' => round($canonicalTotal, 3)]);

            return $movement;
        });
    }

    /** Rebuild the legacy aggregate from the canonical location/bin balances. */
    public function syncLegacyAggregate(int $partId): void
    {
        $part = SparePart::query()->lockForUpdate()->findOrFail($partId);
        $total = (float) PartStockBalance::query()->where('spare_part_id', $partId)->sum('quantity_on_hand');
        $part->update(['available_quantity' => round($total, 3)]);
    }

    public function reserve(int $partId, int $locationId, ?int $binId, int $jobCardId, float $quantity, int $userId): PartReservation
    {
        if ($quantity <= 0) throw ValidationException::withMessages(['quantity' => 'Reservation quantity must be positive.']);

        return DB::transaction(function () use ($partId, $locationId, $binId, $jobCardId, $quantity, $userId) {
            $this->lockLocationForStockOperation($locationId);
            $balance = PartStockBalance::query()
                ->where('spare_part_id', $partId)->where('part_location_id', $locationId)
                ->where('part_bin_id', $binId)->lockForUpdate()->firstOrFail();

            $available = (float) $balance->quantity_on_hand - (float) $balance->quantity_reserved;
            if ($available < $quantity) throw ValidationException::withMessages(['quantity' => 'Insufficient unreserved stock.']);

            $balance->increment('quantity_reserved', $quantity);
            return PartReservation::create([
                'reservation_number' => app(DocumentNumberService::class)->next('part_reservation', 'PR-'),
                'spare_part_id' => $partId, 'part_location_id' => $locationId,
                'part_bin_id' => $binId, 'service_job_card_id' => $jobCardId,
                'quantity' => $quantity, 'status' => 'reserved',
                'reserved_by' => $userId, 'expires_at' => now()->addDays(2),
            ]);
        });
    }

    public function releaseReservation(int $reservationId, int $userId): PartReservation
    {
        return DB::transaction(function () use ($reservationId) {
            $reservation = PartReservation::query()->lockForUpdate()->findOrFail($reservationId);
            $this->lockLocationForStockOperation((int) $reservation->part_location_id);
            if (! in_array($reservation->status, ['reserved', 'partially_issued'], true)) {
                throw ValidationException::withMessages(['reservation' => 'Only active reservations can be released.']);
            }
            $balance = PartStockBalance::query()
                ->where('spare_part_id', $reservation->spare_part_id)
                ->where('part_location_id', $reservation->part_location_id)
                ->where('part_bin_id', $reservation->part_bin_id)->lockForUpdate()->firstOrFail();
            $remaining = max(0, (float) $reservation->quantity - (float) $reservation->quantity_issued);
            if ($remaining > 0) $balance->decrement('quantity_reserved', $remaining);
            $reservation->update(['status' => 'released', 'released_at' => now()]);
            return $reservation->refresh();
        });
    }

    public function consumeReservation(int $reservationId, float $quantity, int $userId): PartStockMovement
    {
        if ($quantity <= 0) throw ValidationException::withMessages(['quantity' => 'Issue quantity must be positive.']);

        return DB::transaction(function () use ($reservationId, $quantity, $userId) {
            $reservation = PartReservation::query()->lockForUpdate()->findOrFail($reservationId);
            if (! in_array($reservation->status, ['reserved', 'partially_issued'], true)) {
                throw ValidationException::withMessages(['reservation_id' => 'Reservation is not available for issue.']);
            }
            if ($reservation->expires_at && $reservation->expires_at->isPast()) {
                throw ValidationException::withMessages(['reservation_id' => 'Reservation has expired. Release it and create a new reservation.']);
            }
            $remaining = (float) $reservation->quantity - (float) $reservation->quantity_issued;
            if ($quantity > $remaining) throw ValidationException::withMessages(['quantity' => 'Issue quantity exceeds the unissued reservation quantity.']);

            $this->lockLocationForStockOperation((int) $reservation->part_location_id);
            $part = SparePart::query()->lockForUpdate()->findOrFail($reservation->spare_part_id);
            $balance = PartStockBalance::query()
                ->where('spare_part_id', $reservation->spare_part_id)
                ->where('part_location_id', $reservation->part_location_id)
                ->where('part_bin_id', $reservation->part_bin_id)
                ->lockForUpdate()->firstOrFail();
            if ((float) $balance->quantity_reserved < $quantity || (float) $balance->quantity_on_hand < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Reserved stock balance is inconsistent; issue was blocked.']);
            }

            $balance->update([
                'quantity_on_hand' => round((float) $balance->quantity_on_hand - $quantity, 3),
                'quantity_reserved' => round((float) $balance->quantity_reserved - $quantity, 3),
            ]);
            $issued = round((float) $reservation->quantity_issued + $quantity, 3);
            $reservation->update([
                'quantity_issued' => $issued,
                'status' => $issued >= (float) $reservation->quantity ? 'issued' : 'partially_issued',
                'issued_at' => now(),
            ]);

            $movement = PartStockMovement::create([
                'movement_number' => app(DocumentNumberService::class)->next('part_stock_movement', 'PSM-'),
                'spare_part_id' => $reservation->spare_part_id,
                'part_location_id' => $reservation->part_location_id,
                'part_bin_id' => $reservation->part_bin_id,
                'movement_type' => 'service_issue',
                'quantity_delta' => -$quantity,
                'unit_cost' => $part->average_cost,
                'reference_type' => PartReservation::class,
                'reference_id' => $reservation->id,
                'notes' => 'Issued against reservation '.$reservation->reservation_number,
                'created_by' => $userId,
                'occurred_at' => now(),
            ]);
            $canonicalTotal = (float) PartStockBalance::query()
                ->where('spare_part_id', $part->id)->sum('quantity_on_hand');
            $part->update(['available_quantity' => round($canonicalTotal, 3)]);
            return $movement;
        });
    }

}
