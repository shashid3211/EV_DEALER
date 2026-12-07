<?php

namespace App\Http\Controllers;

use App\Models\ServiceJobCard;
use App\Models\PartReservation;
use App\Models\ServicePartConsumption;
use App\Models\SparePart;
use App\Services\AuditLogger;
use App\Services\SparePartInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServicePartConsumptionController extends Controller
{
    public function issue(
        Request $request,
        ServiceJobCard $jobCard,
        SparePartInventoryService $inventory,
        AuditLogger $audit,
    ) {
        abort_unless($request->user()->can('service.parts.issue'), 403);
        abort_unless(in_array($jobCard->status, ['approved', 'assigned', 'in_progress'], true), 422,
            'Parts can only be issued after customer estimate approval.');

        $data = $request->validate([
            'spare_part_id' => ['required', 'exists:spare_parts,id'],
            'part_location_id' => ['required', 'exists:part_locations,id'],
            'part_bin_id' => ['nullable', 'exists:part_bins,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'reservation_id' => ['nullable', 'integer', 'exists:part_reservations,id'],
        ]);

        $consumption = DB::transaction(function () use ($request, $jobCard, $data, $inventory, $audit) {
            $part = SparePart::query()->lockForUpdate()->findOrFail($data['spare_part_id']);
            $quantity = (float) $data['quantity'];
            $locationId = (int) $data['part_location_id'];
            $binId = ! empty($data['part_bin_id']) ? (int) $data['part_bin_id'] : null;

            // P9 is the sole stock authority. This negative ledger movement checks
            // unreserved availability and updates the canonical balance atomically.
            if (! empty($data['reservation_id'])) {
                $reservation = PartReservation::query()->whereKey($data['reservation_id'])
                    ->where('service_job_card_id', $jobCard->id)
                    ->where('spare_part_id', $part->id)
                    ->where('part_location_id', $locationId)
                    ->where('part_bin_id', $binId)->firstOrFail();
                $movement = $inventory->consumeReservation((int) $reservation->id, $quantity, (int) $request->user()->id);
            } else {
                $movement = $inventory->move(
                $part->id,
                $locationId,
                $binId,
                -$quantity,
                'service_issue',
                $request->user()->id,
                ServiceJobCard::class,
                $jobCard->id,
                (float) ($part->average_cost ?? 0),
                'Issued to job card '.$jobCard->job_card_number,
                );
            }

            $row = ServicePartConsumption::create([
                'service_job_card_id' => $jobCard->id,
                'spare_part_id' => $part->id,
                'quantity' => $quantity,
                'unit_cost' => $part->average_cost ?? 0,
                'issued_at' => now(),
                'issued_by' => $request->user()->id,
            ]);

            $audit->record('service_part.issued', $row, [], [
                ...$row->toArray(),
                'stock_movement_id' => $movement->id,
                'part_location_id' => $locationId,
                'part_bin_id' => $binId,
            ]);

            return $row;
        });

        return back()->with('success', 'Spare part issued from the selected stock location.');
    }
}
