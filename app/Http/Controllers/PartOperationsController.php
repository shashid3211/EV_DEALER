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

        return Inertia::render('Parts/Operations/Index', [
            'locations' => PartLocation::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'location_type']),
            'parts' => SparePart::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'unit_of_measure']),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'supplier_code', 'name']),
            'jobCards' => \App\Models\ServiceJobCard::latest()->limit(100)->get(['id', 'job_card_number']),
            'transfers' => PartStockTransfer::with(['fromLocation:id,name', 'toLocation:id,name', 'lines.sparePart:id,sku,name'])->latest()->paginate(20)->withQueryString(),
            'reservations' => PartReservation::with(['sparePart:id,sku,name', 'location:id,name', 'jobCard:id,job_card_number'])->latest()->paginate(20)->withQueryString(),
            'counts' => PartStockCount::with('location:id,name')->withCount('lines')->latest()->paginate(20)->withQueryString(),
        ]);
    }
}
