<?php
namespace App\Http\Controllers;

use App\Models\PartLocation;
use App\Models\PartReservation;
use App\Models\PartStockCount;
use App\Models\PartStockTransfer;
use App\Models\SparePart;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartOperationsController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('parts.stock.view'), 403);

        $filters = $request->validate([
            'transfer_status' => ['nullable', 'in:requested,in_transit,partially_received,received,cancelled'],
            'transfer_location_id' => ['nullable', 'integer', 'exists:part_locations,id'],
            'count_status' => ['nullable', 'in:counting,approved'],
        ]);
        $transferQuery = PartStockTransfer::with(['fromLocation:id,name', 'toLocation:id,name', 'lines.sparePart:id,sku,name'])
            ->when($filters['transfer_status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['transfer_location_id'] ?? null, fn ($q, $id) => $q->where(fn ($nested) => $nested->where('from_location_id', $id)->orWhere('to_location_id', $id)));
        $countQuery = PartStockCount::with('location:id,name')->withCount('lines')
            ->when($filters['count_status'] ?? null, fn ($q, $status) => $q->where('status', $status));
        return Inertia::render('Parts/Operations/Index', [
            'locations' => PartLocation::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'location_type']),
            'parts' => SparePart::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'unit_of_measure']),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'supplier_code', 'name']),
            'jobCards' => \\App\\Models\\ServiceJobCard::latest()->limit(100)->get(['id', 'job_card_number']),
            'transfers' => $transferQuery->latest()->paginate(20, ['*'], 'transfers_page')->withQueryString(),
            'reservations' => PartReservation::with(['sparePart:id,sku,name', 'location:id,name', 'jobCard:id,job_card_number'])->latest()->paginate(20)->withQueryString(),
            'counts' => $countQuery->latest()->paginate(20, ['*'], 'counts_page')->withQueryString(),
            'filters' => [
                'transfer_status' => $filters['transfer_status'] ?? '',
                'transfer_location_id' => $filters['transfer_location_id'] ?? '',
                'count_status' => $filters['count_status'] ?? '',
            ],
        ]);
    }
}
