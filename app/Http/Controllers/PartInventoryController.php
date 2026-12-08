<?php
namespace App\Http\Controllers;

use App\Models\PartStockBalance;
use App\Models\PartStockMovement;
use App\Models\SparePart;
use App\Models\PartLocation;
use App\Services\AuditLogger;
use App\Services\SparePartInventoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartInventoryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('parts.stock.view'), 403);
        $filters = $request->validate([
            'part_location_id' => ['nullable', 'integer', 'exists:part_locations,id'],
            'spare_part_id' => ['nullable', 'integer', 'exists:spare_parts,id'],
            'stock_status' => ['nullable', 'in:available,reserved,out'],
        ]);
        $balances = PartStockBalance::query()->with(['sparePart', 'location', 'bin'])
            ->when($filters['part_location_id'] ?? null, fn ($q, $id) => $q->where('part_location_id', $id))
            ->when($filters['spare_part_id'] ?? null, fn ($q, $id) => $q->where('spare_part_id', $id))
            ->when(($filters['stock_status'] ?? '') === 'out', fn ($q) => $q->whereRaw('quantity_on_hand <= quantity_reserved'))
            ->when(($filters['stock_status'] ?? '') === 'available', fn ($q) => $q->whereRaw('quantity_on_hand > quantity_reserved'))
            ->when(($filters['stock_status'] ?? '') === 'reserved', fn ($q) => $q->where('quantity_reserved', '>', 0))
            ->orderBy('spare_part_id')->orderBy('part_location_id')->paginate(50)->withQueryString();
        return Inertia::render('Parts/Stock/Index', [
            'parts' => SparePart::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name']),
            'locations' => PartLocation::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'balances' => $balances,
            'filters' => ['part_location_id' => $filters['part_location_id'] ?? '', 'spare_part_id' => $filters['spare_part_id'] ?? '', 'stock_status' => $filters['stock_status'] ?? ''],
            'summary' => [
                'on_hand' => (float) PartStockBalance::sum('quantity_on_hand'),
                'reserved' => (float) PartStockBalance::sum('quantity_reserved'),
                'available' => (float) PartStockBalance::sum('quantity_on_hand') - (float) PartStockBalance::sum('quantity_reserved'),
                'parts' => PartStockBalance::distinct('spare_part_id')->count('spare_part_id'),
            ],
        ]);
    }

    public function adjust(Request $request, SparePartInventoryService $inventory, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.stock.adjust'), 403);
        $data = $request->validate([
            'spare_part_id' => ['required', 'exists:spare_parts,id'],
            'part_location_id' => ['required', 'exists:part_locations,id'],
            'part_bin_id' => ['nullable', 'exists:part_bins,id'],
            'quantity_delta' => ['required', 'numeric', 'not_in:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $movement = $inventory->move(
            (int) $data['spare_part_id'], (int) $data['part_location_id'],
            $data['part_bin_id'] ? (int) $data['part_bin_id'] : null,
            (float) $data['quantity_delta'], 'adjustment', $request->user()->id,
            null, null, isset($data['unit_cost']) ? (float) $data['unit_cost'] : null,
            $data['reason'],
        );
        $audit->record('part_stock.adjusted', $movement, [], $movement->toArray());
        return back()->with('success', 'Stock adjustment recorded.');
    }

    public function movements(Request $request, SparePart $sparePart): Response
    {
        abort_unless($request->user()->can('parts.stock.view'), 403);
        $filters = $request->validate(['movement_type' => ['nullable', 'string', 'max:40']]);
        $query = PartStockMovement::with(['location', 'bin'])->where('spare_part_id', $sparePart->id)
            ->when($filters['movement_type'] ?? null, fn ($q, $type) => $q->where('movement_type', $type));
        return Inertia::render('Parts/Stock/Movements', [
            'part' => $sparePart,
            'movements' => (clone $query)->latest('occurred_at')->latest('id')->paginate(50)->withQueryString(),
            'filters' => ['movement_type' => $filters['movement_type'] ?? ''],
            'movementTypes' => PartStockMovement::where('spare_part_id', $sparePart->id)->distinct()->orderBy('movement_type')->pluck('movement_type'),
            'summary' => [
                'count' => (clone $query)->count(),
                'inbound' => (float) (clone $query)->where('quantity_delta', '>', 0)->sum('quantity_delta'),
                'outbound' => abs((float) (clone $query)->where('quantity_delta', '<', 0)->sum('quantity_delta')),
            ],
        ]);
    }
}
