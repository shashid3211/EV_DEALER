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
        return Inertia::render('Parts/Stock/Index', [
            'parts' => SparePart::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name']),
            'locations' => PartLocation::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'balances' => PartStockBalance::with(['sparePart', 'location', 'bin'])
                ->when($request->filled('part_location_id'), fn ($q) => $q->where('part_location_id', $request->integer('part_location_id')))
                ->when($request->filled('spare_part_id'), fn ($q) => $q->where('spare_part_id', $request->integer('spare_part_id')))
                ->paginate(50)->withQueryString(),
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
        return Inertia::render('Parts/Stock/Movements', [
            'part' => $sparePart,
            'movements' => PartStockMovement::with(['location', 'bin'])
                ->where('spare_part_id', $sparePart->id)->latest('occurred_at')->paginate(50),
        ]);
    }
}
