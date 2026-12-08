<?php
namespace App\Http\Controllers;

use App\Models\ServiceAppointment;
use App\Models\ServiceJobCard;
use App\Models\User;
use App\Models\SparePart;
use App\Models\PartLocation;
use App\Models\Vehicle;
use App\Enums\VehicleStatus;
use App\Models\ServiceJobComplaint;
use App\Models\ServiceDiagnosisItem;
use App\Models\ServiceEstimateItem;
use App\Models\ServiceEstimateCatalogueItem;
use App\Models\ServiceJobUpdate;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\DecimalAmount;
use App\Services\PdfDocumentService;
use App\Services\CustomerNotificationService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ServiceJobCardController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('service.job-cards.view'), 403);
        return Inertia::render('Service/JobCards/Index', [
            'jobCards' => ServiceJobCard::with(['customer', 'vehicle', 'technician'])
                ->latest()->paginate(25)->withQueryString(),
        ]);
    }

    public function receive(Request $request, ServiceAppointment $appointment, DocumentNumberService $numbers, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.job-cards.create'), 403);
        $data = $request->validate([
            'odometer_km' => ['required', 'numeric', 'min:0'],
            'battery_soc_percent' => ['nullable', 'numeric', 'between:0,100'],
            'customer_complaint' => ['required', 'string', 'max:4000'],
            'complaints' => ['nullable', 'array'],
            'complaints.*' => ['string', 'max:1000'],
        ]);
        $job = DB::transaction(function () use ($request, $appointment, $data, $numbers, $audit) {
            $locked = ServiceAppointment::query()->lockForUpdate()->findOrFail($appointment->id);
            abort_unless(in_array($locked->status, ['scheduled', 'checked_in'], true), 422);
            abort_if(ServiceJobCard::where('service_appointment_id', $locked->id)->exists(), 422,
                'A job card already exists for this appointment.');
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($locked->vehicle_id);
            abort_unless((int) $vehicle->current_customer_id === (int) $locked->customer_id, 422,
                'The selected vehicle is not registered to this customer.');
            abort_unless(in_array($vehicle->status, [VehicleStatus::DELIVERED, VehicleStatus::IN_SERVICE], true), 422,
                'Only a delivered customer vehicle can be received for service.');
            abort_if(ServiceJobCard::where('vehicle_id', $vehicle->id)
                ->whereIn('status', ['received', 'diagnosis', 'estimate_pending', 'approved', 'assigned', 'in_progress', 'qc_pending', 'ready_for_invoice', 'invoiced'])
                ->exists(), 422, 'This vehicle already has an open service job card.');
            $job = ServiceJobCard::create([
                'job_card_number' => $numbers->next('service_job_card', 'JC-'),
                'service_appointment_id' => $locked->id,
                'customer_id' => $locked->customer_id, 'vehicle_id' => $locked->vehicle_id,
                'odometer_km' => $data['odometer_km'],
                'battery_soc_percent' => $data['battery_soc_percent'] ?? null,
                'customer_complaint' => $data['customer_complaint'],
                'service_advisor_id' => $request->user()->id,
                'status' => 'received', 'received_at' => now(), 'created_by' => $request->user()->id,
            ]);
            foreach ($data['complaints'] ?? [$data['customer_complaint']] as $complaint) {
                ServiceJobComplaint::create([
                    'service_job_card_id' => $job->id, 'complaint' => $complaint,
                    'priority' => 'normal', 'customer_confirmed' => true,
                ]);
            }
            $locked->update(['status' => 'checked_in', 'checked_in_at' => now()]);
            $vehicle->update(['status' => VehicleStatus::IN_SERVICE]);
            $audit->record('service_job_card.received', $job, [], $job->toArray());
            return $job;
        });
        return to_route('service.job-cards.show', $job)->with('success', 'Vehicle received and job card created.');
    }

    public function show(Request $request, ServiceJobCard $jobCard): Response
    {
        abort_unless($request->user()->can('service.job-cards.view'), 403);
        $jobCard->load(['customer', 'vehicle', 'complaints', 'diagnosisItems', 'estimateItems', 'parts.sparePart', 'labour', 'updates', 'invoice']);
        return Inertia::render('Service/JobCards/Show', [
            'jobCard' => $jobCard,
            'technicianOptions' => User::query()->whereHas('roles', fn ($query) => $query->where('name', 'Technician'))
                ->orderBy('name')->get(['id', 'name']),
            'partOptions' => SparePart::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'average_cost']),
            'locationOptions' => PartLocation::query()->with(['bins' => fn ($q) => $q->where('is_active', true)])
                ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'estimateCatalogueItems' => ServiceEstimateCatalogueItem::query()->where('is_active', true)
                ->orderBy('name')->get(['id', 'name', 'item_type', 'description', 'default_unit_rate']),
        ]);
    }

    public function downloadEstimatePdf(Request $request, ServiceJobCard $jobCard, PdfDocumentService $documents)
    {
        abort_unless($request->user()->can('service.job-cards.view'), 403);
        abort_unless($jobCard->estimateItems()->exists(), 404, 'No repair estimate exists for this job card.');

        $jobCard->load(['customer', 'vehicle.variant.vehicleModel.brand', 'estimateItems']);
        $path = $documents->store(
            'documents.service.repair-estimate',
            ['jobCard' => $jobCard],
            'generated-documents/repair-estimates',
        );

        return Storage::disk('local')->download(
            $path,
            $jobCard->job_card_number.'-repair-estimate.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function sendEstimatePdfViaWhatsApp(
        Request $request,
        ServiceJobCard $jobCard,
        PdfDocumentService $documents,
        CustomerNotificationService $notifications,
    ) {
        abort_unless($request->user()->can('service.job-cards.view'), 403);
        abort_unless($jobCard->estimateItems()->exists(), 404, 'No repair estimate exists for this job card.');

        $jobCard->load(['customer', 'vehicle.variant.vehicleModel.brand', 'estimateItems']);
        $generatedPath = $documents->store(
            'documents.service.repair-estimate',
            ['jobCard' => $jobCard],
            'generated-documents/repair-estimates',
        );
        $whatsappPath = 'whatsapp-documents/repair-estimates/'.Str::uuid().'.pdf';
        $disk = Storage::disk('local');

        try {
            if (! $disk->copy($generatedPath, $whatsappPath)) {
                throw new \RuntimeException('Unable to prepare the repair estimate PDF for WhatsApp delivery.');
            }

            $latestItemUpdate = $jobCard->estimateItems->max(fn ($item) => $item->updated_at?->timestamp ?? 0);
            $log = $notifications->queueDocument(
                $jobCard->customer_id,
                'repair_estimate_document',
                [
                    'document_number' => $jobCard->job_card_number,
                    'customer_name' => trim(($jobCard->customer->first_name ?? '').' '.($jobCard->customer->last_name ?? '')),
                ],
                $whatsappPath,
                $jobCard->job_card_number.'-repair-estimate.pdf',
                'Repair estimate '.$jobCard->job_card_number,
                'repair-estimate:'.$jobCard->id.':pdf:'.$latestItemUpdate,
            );

            if (data_get($log->metadata, 'document.path') !== $whatsappPath) {
                $disk->delete($whatsappPath);
            }
        } catch (\Throwable $exception) {
            $disk->delete($whatsappPath);
            throw $exception;
        }

        return back()->with('success', 'Repair estimate PDF queued for WhatsApp delivery. Delivery requires the customer’s active WhatsApp consent.');
    }

    public function diagnose(Request $request, ServiceJobCard $jobCard, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.job-cards.diagnose'), 403);
        $data = $request->validate([
            'diagnosis_notes' => ['required', 'string', 'max:5000'],
            'findings' => ['required', 'array', 'min:1'],
            'findings.*.system_area' => ['required', 'string', 'max:100'],
            'findings.*.finding' => ['required', 'string', 'max:1500'],
            'findings.*.severity' => ['required', 'in:low,medium,high,critical'],
            'findings.*.recommended_action' => ['nullable', 'string', 'max:1500'],
        ]);
        DB::transaction(function () use ($request, $jobCard, $data, $audit) {
            $job = ServiceJobCard::query()->lockForUpdate()->findOrFail($jobCard->id);
            abort_unless(in_array($job->status, ['received', 'diagnosis'], true), 422);
            $job->update(['diagnosis_notes' => $data['diagnosis_notes'], 'status' => 'diagnosis']);
            foreach ($data['findings'] as $finding) {
                ServiceDiagnosisItem::create([
                    ...$finding, 'service_job_card_id' => $job->id,
                    'diagnosed_by' => $request->user()->id, 'diagnosed_at' => now(),
                ]);
            }
            $audit->record('service_job_card.diagnosed', $job, [], ['finding_count' => count($data['findings'])]);
        });
        return back()->with('success', 'Diagnosis saved.');
    }

    public function saveEstimate(Request $request, ServiceJobCard $jobCard, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.estimates.manage'), 403);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'in:labour,part,other'],
            'items.*.catalogue_item_id' => ['nullable', 'integer', 'exists:service_estimate_catalogue_items,id'],
            'items.*.description' => ['required', 'string', 'max:240'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_rate' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'between:0,100'],
        ]);
        DB::transaction(function () use ($request, $jobCard, $data, $audit) {
            $job = ServiceJobCard::query()->lockForUpdate()->findOrFail($jobCard->id);
            abort_unless(in_array($job->status, ['diagnosis', 'estimate_pending'], true), 422);
            abort_if($job->estimateItems()->where('approval_status', 'approved')->exists(), 422,
                'An approved estimate cannot be silently replaced.');
            $job->estimateItems()->where('approval_status', 'pending')->delete();
            foreach ($data['items'] as $item) {
                if (! empty($item['catalogue_item_id'])) {
                    $catalogueItem = ServiceEstimateCatalogueItem::query()
                        ->whereKey($item['catalogue_item_id'])->where('is_active', true)->first();
                    abort_unless($catalogueItem && $catalogueItem->item_type === $item['item_type'], 422,
                        'The selected estimate catalogue item is inactive or has a different item type.');
                }
                $gross = round((float) $item['quantity'] * (float) $item['unit_rate'], 2);
                $discount = (float) ($item['discount_amount'] ?? 0);
                abort_if($discount > $gross, 422, 'Discount cannot exceed line value.');
                $taxable = $gross - $discount;
                $tax = round($taxable * ((float) ($item['tax_rate'] ?? 0)) / 100, 2);
                ServiceEstimateItem::create([
                    ...$item, 'service_job_card_id' => $job->id,
                    'discount_amount' => $discount, 'line_total' => $taxable + $tax,
                    'approval_status' => 'pending',
                ]);
            }
            $job->update(['status' => 'estimate_pending']);
            $audit->record('service_estimate.created', $job, [], ['item_count' => count($data['items'])]);
        });
        return back()->with('success', 'Estimate prepared for customer approval.');
    }

    public function customerDecision(Request $request, ServiceJobCard $jobCard, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.estimates.approve'), 403);
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($request, $jobCard, $data, $audit) {
            $job = ServiceJobCard::query()->lockForUpdate()->findOrFail($jobCard->id);
            abort_unless($job->status === 'estimate_pending', 422);
            $status = $data['decision'] === 'approve' ? 'approved' : 'rejected';
            $job->estimateItems()->where('approval_status', 'pending')->update([
                'approval_status' => $status,
                'approved_by_customer_at' => $status === 'approved' ? now() : null,
            ]);
            $job->update(['status' => $status === 'approved' ? 'approved' : 'estimate_rejected']);
            $audit->record('service_estimate.customer_decision', $job, [], [
                'decision' => $data['decision'], 'reason' => $data['reason'] ?? null,
            ]);
        });
        return back()->with('success', 'Customer decision recorded.');
    }

    public function assignTechnician(Request $request, ServiceJobCard $jobCard, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.job-cards.assign'), 403);
        $data = $request->validate(['technician_id' => ['required', 'exists:users,id']]);
        abort_unless(User::query()->whereKey($data['technician_id'])
            ->whereHas('roles', fn ($query) => $query->where('name', 'Technician'))->exists(), 422,
            'Selected user must have the Technician role.');
        abort_unless($jobCard->status === 'approved', 422, 'Customer approval is required before repair assignment.');
        $old = $jobCard->technician_id;
        $jobCard->update(['technician_id' => $data['technician_id'], 'status' => 'assigned']);
        $audit->record('service_job_card.technician_assigned', $jobCard, ['technician_id' => $old], $data);
        return back()->with('success', 'Technician assigned.');
    }

    public function startRepair(Request $request, ServiceJobCard $jobCard, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.job-cards.progress'), 403);
        abort_unless($jobCard->status === 'assigned' && $jobCard->technician_id, 422);
        $jobCard->update(['status' => 'in_progress', 'repair_started_at' => now()]);
        ServiceJobUpdate::create([
            'service_job_card_id' => $jobCard->id, 'status' => 'in_progress',
            'message' => 'Repair work started.', 'visible_to_customer' => true,
            'created_by' => $request->user()->id,
        ]);
        $audit->record('service_job_card.repair_started', $jobCard, ['status' => 'assigned'], ['status' => 'in_progress']);
        return back()->with('success', 'Repair started.');
    }

    public function updateProgress(Request $request, ServiceJobCard $jobCard)
    {
        abort_unless($request->user()->can('service.job-cards.progress'), 403);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'visible_to_customer' => ['required', 'boolean'],
        ]);
        ServiceJobUpdate::create([
            'service_job_card_id' => $jobCard->id, 'status' => $jobCard->status,
            ...$data, 'created_by' => $request->user()->id,
        ]);
        return back()->with('success', 'Service progress updated.');
    }

    public function submitQc(Request $request, ServiceJobCard $jobCard, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.job-cards.qc'), 403);
        abort_unless($jobCard->status === 'in_progress', 422);
        $data = $request->validate(['qc_notes' => ['required', 'string', 'max:2000']]);
        $jobCard->update([
            'status' => 'qc_pending', 'qc_status' => 'pending',
            'qc_notes' => $data['qc_notes'], 'repair_completed_at' => now(),
        ]);
        $audit->record('service_job_card.qc_submitted', $jobCard, ['status' => 'in_progress'], ['status' => 'qc_pending']);
        return back()->with('success', 'Repair submitted for quality inspection.');
    }

    public function completeQc(Request $request, ServiceJobCard $jobCard, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.job-cards.qc-approve'), 403);
        $data = $request->validate(['decision' => ['required', 'in:pass,rework'], 'notes' => ['required', 'string', 'max:2000']]);
        abort_unless($jobCard->status === 'qc_pending', 422);
        $next = $data['decision'] === 'pass' ? 'ready_for_invoice' : 'in_progress';
        $jobCard->update(['status' => $next, 'qc_status' => $data['decision'], 'qc_notes' => $data['notes']]);
        $audit->record('service_job_card.qc_decision', $jobCard, ['status' => 'qc_pending'], ['status' => $next, 'decision' => $data['decision']]);
        return back()->with('success', 'QC decision recorded.');
    }
    public function close(Request $request, ServiceJobCard $jobCard, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.job-cards.close'), 403);

        DB::transaction(function () use ($jobCard, $audit) {
            $job = ServiceJobCard::query()->lockForUpdate()->findOrFail($jobCard->id);
            abort_unless($job->status === 'invoiced', 422, 'Only an invoiced job card can be handed over.');
            $invoice = $job->invoice()->lockForUpdate()->first();
            abort_unless($invoice && $invoice->status === 'paid' && DecimalAmount::toMinor($invoice->balance_due) === 0, 422,
                'The service invoice must be fully paid before handover.');

            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($job->vehicle_id);
            abort_unless($vehicle->status === VehicleStatus::IN_SERVICE, 422, 'Vehicle is not marked as in service.');
            $job->update(['status' => 'closed', 'closed_at' => now()]);
            $vehicle->update(['status' => VehicleStatus::DELIVERED]);
            $audit->record('service_job_card.closed', $job, ['status' => 'invoiced'], [
                'status' => 'closed', 'invoice_id' => $invoice->id, 'invoice_number' => $invoice->invoice_number,
            ]);
        });

        return back()->with('success', 'Service job card closed. Vehicle handover can be completed.');
    }

}
