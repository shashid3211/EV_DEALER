<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\PdiTemplate;
use App\Models\VehicleModel;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PdiTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        return Inertia::render('Settings/PdiTemplates/Index', [
            'templates' => PdiTemplate::with(['brand', 'vehicleModel', 'items'])
                ->orderBy('name')->orderByDesc('version')->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'vehicleModels' => VehicleModel::where('is_active', true)->orderBy('name')->get(['id', 'brand_id', 'name']),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        $data = $this->validatedTemplate($request);

        $template = DB::transaction(function () use ($data, $audit) {
            $this->assertNoActiveDuplicate($data);
            $template = PdiTemplate::create([
                'name' => $data['name'],
                'brand_id' => $data['brand_id'] ?? null,
                'vehicle_model_id' => $data['vehicle_model_id'] ?? null,
                'version' => ((int) PdiTemplate::where('name', $data['name'])
                    ->where('brand_id', $data['brand_id'] ?? null)
                    ->where('vehicle_model_id', $data['vehicle_model_id'] ?? null)
                    ->max('version')) + 1,
                'is_active' => true,
            ]);
            foreach ($data['items'] as $item) {
                $template->items()->create($item);
            }
            $audit->record('pdi_template.created', $template, [], $template->load('items')->toArray());
            return $template;
        });

        return back()->with('success', 'PDI template created.');
    }

    public function createVersion(Request $request, PdiTemplate $template, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        $data = $this->validatedTemplate($request);

        $newTemplate = DB::transaction(function () use ($template, $data, $audit) {
            $locked = PdiTemplate::query()->lockForUpdate()->findOrFail($template->id);
            abort_unless($locked->is_active, 422, 'Only the current active template can be revised.');
            abort_unless(
                $data['name'] === $locked->name
                && (int) ($data['brand_id'] ?? 0) === (int) ($locked->brand_id ?? 0)
                && (int) ($data['vehicle_model_id'] ?? 0) === (int) ($locked->vehicle_model_id ?? 0),
                422,
                'A new version must retain the template name and applicability. Create a separate template to change these.',
            );

            $new = PdiTemplate::create([
                'name' => $locked->name,
                'brand_id' => $locked->brand_id,
                'vehicle_model_id' => $locked->vehicle_model_id,
                'version' => ((int) PdiTemplate::where('name', $locked->name)
                    ->where('brand_id', $locked->brand_id)
                    ->where('vehicle_model_id', $locked->vehicle_model_id)
                    ->max('version')) + 1,
                'is_active' => true,
            ]);
            foreach ($data['items'] as $item) {
                $new->items()->create($item);
            }

            $old = $locked->only(['is_active']);
            $locked->update(['is_active' => false]);
            $audit->record('pdi_template.version_created', $new, [], [
                'source_template_id' => $locked->id,
                'source_version' => $locked->version,
                'new_version' => $new->version,
                'items' => $new->items()->get()->toArray(),
            ]);
            $audit->record('pdi_template.version_superseded', $locked, $old, $locked->only(['is_active']));
            return $new;
        });

        return back()->with('success', 'New PDI template version created. Earlier inspections retain their original checklist.');
    }

    public function deactivate(Request $request, PdiTemplate $template, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        abort_if(!$template->is_active, 422, 'Template is already inactive.');

        DB::transaction(function () use ($template, $audit) {
            $locked = PdiTemplate::query()->lockForUpdate()->findOrFail($template->id);
            abort_if(!$locked->is_active, 422, 'Template is already inactive.');
            $old = $locked->only(['is_active']);
            $locked->update(['is_active' => false]);
            $audit->record('pdi_template.deactivated', $locked, $old, $locked->only(['is_active']));
        });

        return back()->with('success', 'PDI template deactivated.');
    }

    private function validatedTemplate(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'vehicle_model_id' => ['nullable', 'integer', 'exists:vehicle_models,id'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.section' => ['required', 'string', 'max:100'],
            'items.*.inspection_point' => ['required', 'string', 'max:240'],
            'items.*.instructions' => ['nullable', 'string', 'max:2000'],
            'items.*.is_mandatory' => ['required', 'boolean'],
            'items.*.sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        if (!empty($data['vehicle_model_id']) && !empty($data['brand_id'])) {
            validator($data, [
                'vehicle_model_id' => [Rule::exists('vehicle_models', 'id')->where('brand_id', $data['brand_id'])],
            ])->validate();
        }

        return $data;
    }

    private function assertNoActiveDuplicate(array $data): void
    {
        $query = PdiTemplate::query()->where('name', $data['name'])->where('is_active', true);
        ($data['brand_id'] ?? null) ? $query->where('brand_id', $data['brand_id']) : $query->whereNull('brand_id');
        ($data['vehicle_model_id'] ?? null) ? $query->where('vehicle_model_id', $data['vehicle_model_id']) : $query->whereNull('vehicle_model_id');
        abort_if($query->exists(), 422, 'An active template with this name and applicability already exists. Create a new version instead.');
    }
}
