<?php
namespace App\Http\Controllers;

use App\Models\PartLocation;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartLocationController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('parts.locations.view'), 403);
        return Inertia::render('Parts/Locations/Index', [
            'locations' => PartLocation::withCount('bins')->orderBy('name')->paginate(30),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.locations.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:40', 'unique:part_locations,code'],
            'location_type' => ['required', 'in:warehouse,showroom,workshop,transit'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);
        $location = PartLocation::create([...$data, 'is_active' => true]);
        $audit->record('part_location.created', $location, [], $location->toArray());
        return back()->with('success', 'Stock location created.');
    }

    public function createBin(Request $request, PartLocation $location, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.locations.manage'), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:240'],
        ]);
        $bin = $location->bins()->create([...$data, 'is_active' => true]);
        $audit->record('part_bin.created', $bin, [], $bin->toArray());
        return back()->with('success', 'Bin created.');
    }
}
