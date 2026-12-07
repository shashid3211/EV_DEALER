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
use Illuminate\Validation\ValidationException;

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

        DB::transaction(function () use ($request, $jobCard, $data, $inventory, $audit) {
            $part = SparePart::query()->lockForUpdate()->findOrFail($data['spare_part_id']);
            $quantity = (float) $data['quantity'];
            $locationId = (int) $data['part_location_id'];
            $binId = ! empty($data['part_bin_id']) ? (int) $data['part_bin_id'] : null;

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
                    (int) $request->user()->id,
                    ServiceJobCard::class,
                    $jobCard->id,
                    (float) ($part->average_cost ?? 0),
                    'Issued to job card '.$jobCard->job_card_number,
                );
            }

            $row = ServicePartConsumption::create([
                'service_job_card_id' => $jobCard->id,
                'spare_part_id' => $part->id,
                'part_location_id' => $locationId,
                'part_bin_id' => $binId,
                'stock_movement_id' => $movement->id,
                'quantity' => $quantity,
                'unit_cost' => $part->average_cost ?? 0,
                'issued_at' => now(),
                'issued_by' => $request->user()->id,
            ]);

            $audit->record('service_part.issued', $row, [], [
                ...$row->toArray(),
                'stock_movement_id' => $movement->id,
            ]);
        });

        return back()->with('success', 'Spare part issued from the selected stock location.');
    }

    public function reverse(
        Request $request,
        ServiceJobCard $jobCard,
        ServicePartConsumption $consumption,
        SparePartInventoryService $inventory,
        AuditLogger $audit,
    ) {
        abort_unless($request->user()->can('service.parts.issue'), 403);
        abort_unless((int) $consumption->service_job_card_id === (int) $jobCard->id, 404);
        abort_unless(in_array($jobCard->status, ['approved', 'assigned', 'in_progress'], true), 422,
            'Issued parts can only be reversed before the job card enters quality control or invoicing.');

        DB::transaction(function () use ($request, $jobCard, $consumption, $inventory, $audit) {
            $locked = ServicePartConsumption::query()->lockForUpdate()->findOrFail($consumption->id);
            if ($locked->reversed_at) {
                throw ValidationException::withMessages(['consumption' => 'This parts issue has already been reversed.']);
            }
            if (! $locked->part_location_id || ! $locked->stock_movement_id) {
                throw ValidationException::withMessages(['consumption' => 'This legacy issue has no stock location/movement reference and cannot be safely reversed.']);
            }

            $movement = $inventory->move(
                (int) $locked->spare_part_id,
                (int) $locked->part_location_id,
                $locked->part_bin_id ? (int) $locked->part_bin_id : null,
                (float) $locked->quantity,
                'service_issue_reversal',
                (int) $request->user()->id,
                ServicePartConsumption::class,
                $locked->id,
                (float) $locked->unit_cost,
                'Reversal of issue for job card '.$jobCard->job_card_number,
            );

            $locked->update([
                'reversed_at' => now(),
                'reversed_by' => $request->user()->id,
            ]);

            $audit->record('service_part.issue_reversed', $locked, [], [
                'service_job_card_id' => $jobCard->id,
                'original_stock_movement_id' => $locked->stock_movement_id,
                'reversal_stock_movement_id' => $movement->id,
                'quantity_returned' => $locked->quantity,
            ]);
        });

        return back()->with('success', 'Issued part quantity returned to its original stock location.');
    }
}
