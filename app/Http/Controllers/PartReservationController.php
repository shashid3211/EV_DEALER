<?php
namespace App\Http\Controllers;

use App\Models\PartReservation;
use App\Services\AuditLogger;
use App\Services\SparePartInventoryService;
use Illuminate\Http\Request;

class PartReservationController extends Controller
{
    public function store(Request $request, SparePartInventoryService $inventory, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.reservations.manage'), 403);
        $data = $request->validate([
            'spare_part_id' => ['required', 'exists:spare_parts,id'],
            'part_location_id' => ['required', 'exists:part_locations,id'],
            'part_bin_id' => ['nullable', 'exists:part_bins,id'],
            'service_job_card_id' => ['required', 'exists:service_job_cards,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
        ]);
        $reservation = $inventory->reserve(
            (int) $data['spare_part_id'], (int) $data['part_location_id'],
            $data['part_bin_id'] ? (int) $data['part_bin_id'] : null,
            (int) $data['service_job_card_id'], (float) $data['quantity'], $request->user()->id,
        );
        $audit->record('part_stock.reserved', $reservation, [], $reservation->toArray());
        return back()->with('success', 'Part reserved for job card.');
    }

    public function release(Request $request, PartReservation $reservation, SparePartInventoryService $inventory, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.reservations.manage'), 403);
        $before = $reservation->toArray();
        $released = $inventory->releaseReservation($reservation->id, $request->user()->id);
        $audit->record('part_stock.reservation_released', $released, $before, $released->toArray());
        return back()->with('success', 'Part reservation released.');
    }
}
