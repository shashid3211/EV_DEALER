<?php
namespace App\Http\Controllers;

use App\Models\PartStockBalance;
use App\Models\PartStockMovement;
use App\Models\PartStockTransfer;
use App\Models\SparePart;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\SparePartInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartStockTransferController extends Controller
{
    public function store(Request $request, DocumentNumberService $numbers, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.transfers.manage'), 403);
        $data = $request->validate([
            'from_location_id' => ['required', 'exists:part_locations,id', 'different:to_location_id'],
            'to_location_id' => ['required', 'exists:part_locations,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.spare_part_id' => ['required', 'exists:spare_parts,id'],
            'lines.*.quantity_requested' => ['required', 'numeric', 'gt:0'],
            'lines.*.source_part_bin_id' => ['nullable', 'integer', 'exists:part_bins,id'],
            'lines.*.destination_part_bin_id' => ['nullable', 'integer', 'exists:part_bins,id'],
        ]);
        $transfer = DB::transaction(function () use ($request, $data, $numbers, $audit) {
            $transfer = PartStockTransfer::create([
                'transfer_number' => $numbers->next('part_stock_transfer', 'PST-'),
                'from_location_id' => $data['from_location_id'],
                'to_location_id' => $data['to_location_id'],
                'status' => 'requested', 'requested_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['lines'] as $line) {
                if (! empty($line['source_part_bin_id'])) {
                    \App\Models\PartBin::whereKey($line['source_part_bin_id'])->where('part_location_id', $data['from_location_id'])->where('is_active', true)->firstOrFail();
                }
                if (! empty($line['destination_part_bin_id'])) {
                    \App\Models\PartBin::whereKey($line['destination_part_bin_id'])->where('part_location_id', $data['to_location_id'])->where('is_active', true)->firstOrFail();
                }
                $transfer->lines()->create($line);
            }
            $audit->record('part_stock_transfer.created', $transfer, [], $transfer->toArray());
            return $transfer;
        });
        return back()->with('success', "Transfer {$transfer->transfer_number} created.");
    }

    public function dispatch(Request $request, PartStockTransfer $transfer, AuditLogger $audit, SparePartInventoryService $inventory)
    {
        abort_unless($request->user()->can('parts.transfers.approve'), 403);
        DB::transaction(function () use ($request, $transfer, $audit, $inventory) {
            $locked = PartStockTransfer::with('lines')->lockForUpdate()->findOrFail($transfer->id);
            abort_unless($locked->status === 'requested', 422);
            foreach ($locked->lines as $line) {
                $inventory->move(
                    (int) $line->spare_part_id,
                    (int) $locked->from_location_id,
                    $line->source_part_bin_id ? (int) $line->source_part_bin_id : null,
                    -1 * (float) $line->quantity_requested,
                    'transfer_out', (int) $request->user()->id,
                    PartStockTransfer::class, (int) $locked->id,
                    null, 'Transfer dispatch '.$locked->transfer_number,
                );
                $line->update(['quantity_dispatched' => $line->quantity_requested]);
            }
            $locked->update(['status' => 'in_transit', 'approved_by' => $request->user()->id, 'dispatched_at' => now()]);
            $audit->record('part_stock_transfer.dispatched', $locked, ['status' => 'requested'], ['status' => 'in_transit']);
        });
        return back()->with('success', 'Transfer dispatched.');
    }

    public function receive(Request $request, PartStockTransfer $transfer, AuditLogger $audit, SparePartInventoryService $inventory)
    {
        abort_unless($request->user()->can('parts.transfers.receive'), 403);
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['required', 'integer'],
            'lines.*.quantity_received' => ['required', 'numeric', 'min:0'],
        ]);
        DB::transaction(function () use ($request, $transfer, $data, $audit, $inventory) {
            $locked = PartStockTransfer::with('lines')->lockForUpdate()->findOrFail($transfer->id);
            abort_unless(in_array($locked->status, ['in_transit', 'partially_received'], true), 422);
            foreach ($data['lines'] as $received) {
                $line = $locked->lines->firstWhere('id', $received['id']);
                abort_unless($line, 422, 'Transfer line does not belong to this transfer.');
                $qty = (float) $received['quantity_received'];
                SparePart::query()->lockForUpdate()->findOrFail($line->spare_part_id);
                if ($qty <= 0) continue;
                $remaining = (float) $line->quantity_dispatched - (float) $line->quantity_received;
                abort_if($qty > $remaining, 422, 'Received quantity exceeds the remaining dispatched quantity.');
                $inventory->move(
                    (int) $line->spare_part_id,
                    (int) $locked->to_location_id,
                    $line->destination_part_bin_id ? (int) $line->destination_part_bin_id : null,
                    $qty,
                    'transfer_in', (int) $request->user()->id,
                    PartStockTransfer::class, (int) $locked->id,
                    null, 'Transfer receipt '.$locked->transfer_number,
                );
                $line->update(['quantity_received' => (float) $line->quantity_received + $qty]);
            }
            $allReceived = $locked->lines()->whereColumn('quantity_received', '<', 'quantity_dispatched')->doesntExist();
            $locked->update(['status' => $allReceived ? 'received' : 'partially_received', 'received_at' => $allReceived ? now() : null]);
            $audit->record('part_stock_transfer.received', $locked, [], ['status' => $locked->status]);
        });
        return back()->with('success', 'Transfer receipt recorded.');
    }
}
