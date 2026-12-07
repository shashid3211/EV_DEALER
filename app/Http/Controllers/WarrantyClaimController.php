<?php
namespace App\Http\Controllers;

use App\Models\VehicleWarranty;
use App\Models\WarrantyClaim;
use App\Models\WarrantyClaimEvent;
use App\Models\ServiceJobCard;
use App\Models\VehicleComponentInstallation;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\WarrantyEligibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\WarrantyClaimDocument;
use Inertia\Inertia;
use Inertia\Response;

class WarrantyClaimController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('warranty.claims.view'), 403);
        return Inertia::render('Warranty/Claims/Index', [
            'claims' => WarrantyClaim::with(['vehicle', 'customer', 'component', 'events', 'documents'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()->paginate(25)->withQueryString(),
            'warranties' => VehicleWarranty::with(['vehicle.variant.vehicleModel.brand', 'customer', 'policy'])
                ->where('status', 'active')->latest()->get(),
            'jobCards' => ServiceJobCard::with(['vehicle', 'customer'])->latest()->limit(200)->get(),
            'components' => \App\Models\VehicleComponent::whereIn('component_type', ['battery', 'motor', 'controller', 'charger', 'other'])->orderBy('serial_number')->get(),
            'filters' => $request->only('status'),
        ]);
    }

    public function store(
        Request $request,
        WarrantyEligibilityService $eligibility,
        DocumentNumberService $numbers,
        AuditLogger $audit,
    ) {
        abort_unless($request->user()->can('warranty.claims.create'), 403);
        $data = $request->validate([
            'vehicle_warranty_id' => ['required', 'exists:vehicle_warranties,id'],
            'vehicle_component_id' => ['nullable', 'exists:vehicle_components,id'],
            'service_job_card_id' => ['required', 'exists:service_job_cards,id'],
            'claim_type' => ['required', 'in:vehicle,battery,motor,controller,charger,other'],
            'failure_date' => ['required', 'date'],
            'customer_complaint' => ['required', 'string', 'max:3000'],
            'diagnosis' => ['required', 'string', 'max:5000'],
            'requested_amount' => ['nullable', 'numeric', 'min:0'],
            'odometer_km' => ['nullable', 'numeric', 'min:0'],
        ]);

        $warranty = VehicleWarranty::with('vehicle')->findOrFail($data['vehicle_warranty_id']);
        abort_unless($warranty->status === 'active', 422, 'Only an active vehicle warranty can be used for a claim.');
        abort_unless($warranty->vehicle !== null
            && (int) $warranty->vehicle->current_customer_id === (int) $warranty->customer_id, 422,
            'The warranty customer does not match the vehicle current owner.');
        $jobCard = ServiceJobCard::findOrFail($data['service_job_card_id']);
        abort_unless((int) $jobCard->vehicle_id === (int) $warranty->vehicle_id
            && (int) $jobCard->customer_id === (int) $warranty->customer_id, 422,
            'The selected service job card does not belong to the warranty vehicle and customer.');
        if (! empty($data['vehicle_component_id'])) {
            $component = \App\Models\VehicleComponent::findOrFail($data['vehicle_component_id']);
            if (in_array($data['claim_type'], ['battery', 'motor', 'controller', 'charger'], true)) {
                abort_unless($component->component_type === $data['claim_type'], 422, 'Selected component type does not match the claim type.');
            }
            $installed = VehicleComponentInstallation::query()
                ->where('vehicle_id', $warranty->vehicle_id)
                ->where('vehicle_component_id', $data['vehicle_component_id'])
                ->whereDate('installed_at', '<=', $data['failure_date'])
                ->where(fn ($q) => $q->whereNull('removed_at')->orWhereDate('removed_at', '>=', $data['failure_date']))
                ->exists();
            abort_unless($installed, 422, 'The selected component was not installed in this vehicle on the failure date.');
        }
        $componentType = in_array($data['claim_type'], ['battery', 'motor'], true) ? $data['claim_type'] : 'vehicle';
        $check = $eligibility->check($warranty, $componentType, \Carbon\Carbon::parse($data['failure_date']),
            isset($data['odometer_km']) ? (float) $data['odometer_km'] : null);
        abort_unless($check['eligible'], 422, implode(' ', $check['reasons']));

        $claim = DB::transaction(function () use ($request, $data, $warranty, $numbers, $audit) {
            $claim = WarrantyClaim::create([
                ...$data,
                'claim_number' => $numbers->next('warranty_claim', 'WC-'),
                'warranty_policy_id' => $warranty->warranty_policy_id,
                'vehicle_id' => $warranty->vehicle_id,
                'customer_id' => $warranty->customer_id,
                'status' => 'draft',
                'created_by' => $request->user()->id,
            ]);
            WarrantyClaimEvent::create([
                'warranty_claim_id' => $claim->id, 'event_type' => 'created',
                'to_status' => 'draft', 'recorded_by' => $request->user()->id,
                'occurred_at' => now(),
            ]);
            $audit->record('warranty_claim.created', $claim, [], $claim->toArray());
            return $claim;
        });

        return back()->with('success', "Warranty claim {$claim->claim_number} created.");
    }


    public function uploadDocument(Request $request, WarrantyClaim $claim, AuditLogger $audit)
    {
        abort_unless($request->user()->can('warranty.claims.create'), 403);
        $data = $request->validate([
            'document_type' => ['required', 'in:diagnostic_report,battery_report,photo,invoice,video,other'],
            'file' => ['required', 'file', 'max:25600', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,mp4,mov'],
        ]);
        $file = $data['file'];
        $path = $file->store('warranty-claims/'.$claim->id, 'local');
        $document = WarrantyClaimDocument::create([
            'warranty_claim_id' => $claim->id,
            'document_type' => $data['document_type'],
            'disk' => 'local',
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);
        $audit->record('warranty_claim.document_uploaded', $document, [], $document->toArray());
        return back()->with('success', 'Warranty evidence uploaded to private storage.');
    }

    public function downloadDocument(Request $request, WarrantyClaimDocument $document)
    {
        abort_unless($request->user()->can('warranty.claims.view'), 403);
        // Evidence must remain inside the private directory belonging to its claim.
        // This also fails closed if a corrupted document row contains an arbitrary path.
        $expectedPrefix = 'warranty-claims/'.$document->warranty_claim_id.'/';
        abort_unless($document->disk === 'local'
            && str_starts_with($document->path, $expectedPrefix)
            && Storage::disk('local')->exists($document->path), 404);
        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function submit(Request $request, WarrantyClaim $claim, AuditLogger $audit)
    {
        abort_unless($request->user()->can('warranty.claims.submit'), 403);
        $data = $request->validate(['submission_notes' => ['nullable', 'string', 'max:3000']]);
        DB::transaction(function () use ($request, $claim, $audit, $data) {
            $locked = WarrantyClaim::query()->lockForUpdate()->findOrFail($claim->id);
            abort_unless(in_array($locked->status, ['draft', 'information_requested'], true), 422);
            $previous = $locked->status;
            $locked->update(['status' => 'submitted', 'submitted_at' => now()]);
            WarrantyClaimEvent::create([
                'warranty_claim_id' => $locked->id, 'event_type' => $previous === 'draft' ? 'submitted' : 'resubmitted',
                'from_status' => $previous, 'to_status' => 'submitted',
                'notes' => $data['submission_notes'] ?? null,
                'recorded_by' => $request->user()->id, 'occurred_at' => now(),
            ]);
            $audit->record('warranty_claim.submitted', $locked, ['status' => $previous], ['status' => 'submitted']);
        });
        return back()->with('success', 'Claim submitted for OEM review.');
    }

    public function recordOemDecision(Request $request, WarrantyClaim $claim, AuditLogger $audit)
    {
        abort_unless($request->user()->can('warranty.claims.approve'), 403);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected,more_information'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'oem_reference' => ['nullable', 'string', 'max:120'],
            'decision_notes' => ['required', 'string', 'max:3000'],
        ]);
        DB::transaction(function () use ($request, $claim, $data, $audit) {
            $locked = WarrantyClaim::query()->lockForUpdate()->findOrFail($claim->id);
            abort_unless($locked->status === 'submitted', 422);
            if ($data['decision'] === 'approved') {
                abort_unless(array_key_exists('approved_amount', $data) && $data['approved_amount'] !== null, 422,
                    'Approved amount is required.');
                abort_if($locked->requested_amount !== null && (float) $data['approved_amount'] > (float) $locked->requested_amount, 422,
                    'Approved amount cannot exceed the requested amount.');
            }
            $newStatus = $data['decision'] === 'more_information' ? 'information_requested' : $data['decision'];
            $locked->update([
                'status' => $newStatus,
                'approved_amount' => $data['approved_amount'] ?? null,
                'oem_reference' => $data['oem_reference'] ?? null,
                'decision_notes' => $data['decision_notes'],
                'decision_at' => now(),
            ]);
            WarrantyClaimEvent::create([
                'warranty_claim_id' => $locked->id, 'event_type' => 'oem_decision',
                'from_status' => 'submitted', 'to_status' => $newStatus,
                'notes' => $data['decision_notes'], 'oem_reference' => $data['oem_reference'] ?? null,
                'amount' => $data['approved_amount'] ?? null,
                'recorded_by' => $request->user()->id, 'occurred_at' => now(),
            ]);
            $audit->record('warranty_claim.oem_decision', $locked, ['status' => 'submitted'], ['status' => $newStatus]);
        });
        return back()->with('success', 'OEM decision recorded.');
    }

    public function recordSettlement(Request $request, WarrantyClaim $claim, AuditLogger $audit)
    {
        abort_unless($request->user()->can('warranty.claims.settle'), 403);
        $data = $request->validate(['settlement_reference' => ['required', 'string', 'max:120'], 'notes' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $claim, $data, $audit) {
            $locked = WarrantyClaim::query()->lockForUpdate()->findOrFail($claim->id);
            abort_unless($locked->status === 'approved', 422, 'Only approved claims can be settled.');
            $locked->update(['status' => 'settled', 'settled_at' => now()]);
            WarrantyClaimEvent::create([
                'warranty_claim_id' => $locked->id, 'event_type' => 'settled',
                'from_status' => 'approved', 'to_status' => 'settled',
                'notes' => $data['notes'] ?? null, 'oem_reference' => $data['settlement_reference'],
                'amount' => $locked->approved_amount, 'recorded_by' => $request->user()->id,
                'occurred_at' => now(),
            ]);
            $audit->record('warranty_claim.settled', $locked, ['status' => 'approved'], ['status' => 'settled']);
        });
        return back()->with('success', 'Warranty claim settlement recorded.');
    }
}
