<?php
namespace App\Http\Controllers;

use App\Models\PartStockBalance;
use App\Models\PartStockCount;
use App\Models\PartLocation;
use App\Models\SparePart;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\SparePartInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartStockCountController extends Controller
{
    public function store(Request $request, DocumentNumberService $numbers, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.stock-counts.manage'), 403);
        $data = $request->validate([
            'part_location_id' => ['required', 'exists:part_locations,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $count = DB::transaction(function () use ($data, $numbers, $request, $audit) {
            // Lock the location row shared with inventory operations. This
            // serializes count opening against stock movements and prevents
            // overlapping physical counts at one location.
            PartLocation::query()->whereKey($data['part_location_id'])
                ->where('is_active', true)->lockForUpdate()->firstOrFail();

            $existingCount = PartStockCount::query()
                ->where('part_location_id', $data['part_location_id'])
                ->where('status', 'counting')
                ->exists();
            if ($existingCount) {
                throw ValidationException::withMessages([
                    'part_location_id' => 'A physical stock count is already in progress at this location.',
                ]);
            }

            $count = PartStockCount::create([
                'count_number' => $numbers->next('part_stock_count', 'PSC-'),
                'part_location_id' => $data['part_location_id'],
                'status' => 'counting', 'counted_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);
            // Capture every existing location/bin balance, including balances for
            // inactive catalogue parts that still carry stock.
            $balances = PartStockBalance::where('part_location_id', $count->part_location_id)
                ->orderBy('spare_part_id')->orderBy('part_bin_id')->get();

            foreach ($balances as $balance) {
                $count->lines()->create([
                    'spare_part_id' => $balance->spare_part_id, 'part_bin_id' => $balance->part_bin_id,
                    'system_quantity' => $balance->quantity_on_hand,
                    'counted_quantity' => null, 'variance_quantity' => null,
                ]);
            }

            // Active parts with no balance at this location must still be
            // physically checked. They are represented as zero-quantity,
            // unbinned lines because no bin assignment exists for them.
            $partsWithoutLocationBalance = SparePart::query()
                ->where('is_active', true)
                ->whereNotIn('id', PartStockBalance::query()
                    ->select('spare_part_id')
                    ->where('part_location_id', $count->part_location_id))
                ->orderBy('id')
                ->get(['id']);

            foreach ($partsWithoutLocationBalance as $part) {
                $count->lines()->create([
                    'spare_part_id' => $part->id,
                    'part_bin_id' => null,
                    'system_quantity' => 0,
                    'counted_quantity' => null,
                    'variance_quantity' => null,
                ]);
            }

            if ($balances->isEmpty() && $partsWithoutLocationBalance->isEmpty()) {
                throw ValidationException::withMessages([
                    'part_location_id' => 'There are no active spare parts or stock balances to count at this location.',
                ]);
            }
            $audit->record('part_stock_count.created', $count, [], $count->toArray());
            return $count;
        });

        return back()->with('success', "Stock count {$count->count_number} opened.");
    }

    public function show(Request $request, PartStockCount $count): \Inertia\Response
    {
        abort_unless($request->user()->can('parts.stock-counts.manage'), 403);
        return \Inertia\Inertia::render('Parts/Operations/StockCount', [
            'count' => $count->load(['location', 'countedBy:id,name', 'approvedBy:id,name', 'lines.sparePart:id,sku,name', 'lines.bin:id,code']),
        ]);
    }

    public function recordLines(Request $request, PartStockCount $count, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.stock-counts.manage'), 403);
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['required', 'integer'],
            'lines.*.counted_quantity' => ['required', 'numeric', 'min:0'],
            'lines.*.notes' => ['nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($count, $data, $request, $audit) {
            $lockedCount = PartStockCount::query()->lockForUpdate()->findOrFail($count->id);
            abort_unless($lockedCount->status === 'counting', 422);
            foreach ($data['lines'] as $row) {
                $line = $lockedCount->lines()->lockForUpdate()->findOrFail($row['id']);
                $line->update([
                    'counted_quantity' => $row['counted_quantity'],
                    'variance_quantity' => round((float) $row['counted_quantity'] - (float) $line->system_quantity, 3),
                    'notes' => $row['notes'] ?? null,
                ]);
            }
            $complete = ! $lockedCount->lines()->whereNull('counted_quantity')->exists();
            $lockedCount->update(['counted_at' => $complete ? now() : null]);
            $audit->record('part_stock_count.lines_recorded', $lockedCount, [], [
                'submitted_line_count' => count($data['lines']),
                'all_lines_counted' => $complete,
            ]);
        });
        return back()->with('success', 'Physical count quantities saved.');
    }

    public function approve(Request $request, PartStockCount $count, AuditLogger $audit, SparePartInventoryService $inventory)
    {
        abort_unless($request->user()->can('parts.stock-counts.approve'), 403);
        DB::transaction(function () use ($request, $count, $audit, $inventory) {
            $locked = PartStockCount::with('lines')->lockForUpdate()->findOrFail($count->id);
            abort_unless($locked->status === 'counting', 422);
            abort_if($locked->lines->isEmpty(), 422, 'A stock count without lines cannot be approved.');
            abort_if($locked->lines->contains(fn ($line) => $line->counted_quantity === null), 422,
                'Every stock count line must be counted.');
            foreach ($locked->lines as $line) {
                SparePart::query()->lockForUpdate()->findOrFail($line->spare_part_id);
                $variance = (float) $line->variance_quantity;
                if ($variance == 0.0) continue;
                $inventory->move(
                    (int) $line->spare_part_id,
                    (int) $locked->part_location_id,
                    $line->part_bin_id ? (int) $line->part_bin_id : null,
                    $variance,
                    'stocktake_adjustment', (int) $request->user()->id,
                    PartStockCount::class, (int) $locked->id,
                    null, 'Approved physical stock count variance',
                );
            }
            $locked->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
            $audit->record('part_stock_count.approved', $locked, ['status' => 'counting'], ['status' => 'approved']);
        });
        return back()->with('success', 'Stock count approved and variances posted.');
    }
}
