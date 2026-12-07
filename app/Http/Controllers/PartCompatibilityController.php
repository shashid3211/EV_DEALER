<?php
namespace App\Http\Controllers;

use App\Models\PartCompatibility;
use App\Models\SparePart;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class PartCompatibilityController extends Controller
{
    public function store(Request $request, SparePart $sparePart, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.catalogue.manage'), 403);
        $data = $request->validate([
            'brand_id' => ['nullable', 'exists:brands,id'],
            'vehicle_model_id' => ['nullable', 'exists:vehicle_models,id'],
            'variant_id' => ['nullable', 'exists:vehicle_variants,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        abort_if(! $data['brand_id'] && ! $data['vehicle_model_id'] && ! $data['variant_id'], 422,
            'Specify at least one compatibility level.');
        $compatibility = PartCompatibility::firstOrCreate(
            ['spare_part_id' => $sparePart->id, 'brand_id' => $data['brand_id'] ?? null,
                'vehicle_model_id' => $data['vehicle_model_id'] ?? null, 'variant_id' => $data['variant_id'] ?? null],
            ['notes' => $data['notes'] ?? null],
        );
        $audit->record('part_compatibility.created', $compatibility, [], $compatibility->toArray());
        return back()->with('success', 'Part compatibility saved.');
    }

    public function destroy(Request $request, PartCompatibility $compatibility, AuditLogger $audit)
    {
        abort_unless($request->user()->can('parts.catalogue.manage'), 403);
        $before = $compatibility->toArray();
        $compatibility->delete();
        $audit->record('part_compatibility.deleted', $compatibility, $before, []);
        return back()->with('success', 'Compatibility removed.');
    }
}
