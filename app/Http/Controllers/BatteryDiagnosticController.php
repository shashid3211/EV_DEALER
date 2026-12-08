<?php
namespace App\Http\Controllers;

use App\Models\BatteryDiagnostic;
use App\Models\Vehicle;
use App\Models\VehicleComponent;
use App\Services\PdfDocumentService;
use App\Services\CustomerNotificationService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BatteryDiagnosticController extends Controller
{
    public function index(Request $request, Vehicle $vehicle): Response
    {
        abort_unless($request->user()->can('battery-diagnostics.view'), 403);
        return Inertia::render('Components/BatteryDiagnostics/Index', [
            'vehicle' => $vehicle->load('variant.vehicleModel.brand'),
            'components' => VehicleComponent::where('component_type', 'battery')
                ->whereHas('installations', fn ($q) => $q->where('vehicle_id', $vehicle->id)->where('is_current', true))
                ->orderBy('serial_number')->get(),
            'diagnostics' => BatteryDiagnostic::with('component')
                ->where('vehicle_id', $vehicle->id)->latest('measured_at')->paginate(20),
        ]);
    }

    public function store(Request $request, Vehicle $vehicle, AuditLogger $audit)
    {
        abort_unless($request->user()->can('battery-diagnostics.create'), 403);
        $data = $request->validate([
            'vehicle_component_id' => ['required', 'exists:vehicle_components,id'],
            'service_job_card_id' => ['nullable', 'exists:service_job_cards,id'],
            'diagnostic_type' => ['required', 'in:periodic,complaint,warranty,pre_delivery'],
            'state_of_health_percent' => ['nullable', 'numeric', 'between:0,100'],
            'state_of_charge_percent' => ['nullable', 'numeric', 'between:0,100'],
            'cycle_count' => ['nullable', 'integer', 'min:0'],
            'pack_voltage' => ['nullable', 'numeric', 'gt:0'],
            'min_cell_voltage' => ['nullable', 'numeric', 'gt:0'],
            'max_cell_voltage' => ['nullable', 'numeric', 'gt:0'],
            'temperature_min_c' => ['nullable', 'numeric'],
            'temperature_max_c' => ['nullable', 'numeric'],
            'bms_fault_codes' => ['nullable', 'array'],
            'bms_fault_codes.*' => ['string', 'max:80'],
            'technician_notes' => ['nullable', 'string', 'max:3000'],
            'measured_at' => ['required', 'date', 'before_or_equal:now'],
        ]);

        $component = VehicleComponent::findOrFail($data['vehicle_component_id']);
        abort_unless($component->component_type === 'battery', 422, 'Selected component is not a battery.');
        $installed = \App\Models\VehicleComponentInstallation::where('vehicle_id', $vehicle->id)
            ->where('vehicle_component_id', $component->id)->where('is_current', true)->exists();
        abort_unless($installed, 422, 'Battery diagnostics can only be recorded for a battery currently installed in this vehicle.');
        abort_if(isset($data['min_cell_voltage'], $data['max_cell_voltage'])
            && (float) $data['min_cell_voltage'] > (float) $data['max_cell_voltage'], 422,
            'Minimum cell voltage cannot exceed maximum cell voltage.');
        abort_if(isset($data['temperature_min_c'], $data['temperature_max_c'])
            && (float) $data['temperature_min_c'] > (float) $data['temperature_max_c'], 422,
            'Minimum temperature cannot exceed maximum temperature.');

        $diagnostic = BatteryDiagnostic::create([
            ...$data, 'vehicle_id' => $vehicle->id,
            'measured_by' => $request->user()->id,
        ]);
        $audit->record('battery_diagnostic.created', $diagnostic, [], $diagnostic->toArray());
        return back()->with('success', 'Battery diagnostic record saved.');
    }

    public function downloadReport(Request $request, Vehicle $vehicle, BatteryDiagnostic $diagnostic, PdfDocumentService $documents)
    {
        abort_unless($request->user()->can('battery-diagnostics.view'), 403);
        abort_unless((int) $diagnostic->vehicle_id === (int) $vehicle->id, 404);
        $vehicle->load(['customer', 'variant.vehicleModel.brand']);
        $diagnostic->load(['component', 'jobCard']);
        $path = $documents->store(
            'documents.components.battery-health-report',
            ['vehicle' => $vehicle, 'diagnostic' => $diagnostic],
            'generated-documents/battery-health-reports',
        );
        return Storage::disk('local')->download(
            $path,
            'battery-health-'.$vehicle->chassis_number.'-'.$diagnostic->id.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function sendReportViaWhatsApp(
        Request $request,
        Vehicle $vehicle,
        BatteryDiagnostic $diagnostic,
        PdfDocumentService $documents,
        CustomerNotificationService $notifications,
    ): RedirectResponse {
        abort_unless($request->user()->can('battery-diagnostics.view'), 403);
        abort_unless((int) $diagnostic->vehicle_id === (int) $vehicle->id, 404);
        abort_unless($vehicle->current_customer_id, 422, 'This vehicle has no current customer linked to receive the report.');
        $vehicle->load(['customer', 'variant.vehicleModel.brand']);
        $diagnostic->load(['component', 'jobCard']);
        $generatedPath = $documents->store(
            'documents.components.battery-health-report',
            ['vehicle' => $vehicle, 'diagnostic' => $diagnostic],
            'generated-documents/battery-health-reports',
        );
        $whatsappPath = 'whatsapp-documents/battery-health-reports/'.Str::uuid().'.pdf';
        $disk = Storage::disk('local');

        try {
            if (! $disk->copy($generatedPath, $whatsappPath)) {
                throw new \RuntimeException('Unable to prepare the battery health report for WhatsApp delivery.');
            }
            $customerName = trim(($vehicle->customer->first_name ?? '').' '.($vehicle->customer->last_name ?? ''));
            $log = $notifications->queueDocument(
                $vehicle->current_customer_id,
                'battery_health_report_document',
                [
                    'customer_name' => $customerName ?: ($vehicle->customer->business_name ?? 'Customer'),
                    'document_number' => 'BHR-'.$diagnostic->id,
                    'vehicle_number' => $vehicle->chassis_number,
                ],
                $whatsappPath,
                'battery-health-'.$vehicle->chassis_number.'-'.$diagnostic->id.'.pdf',
                'Battery health report BHR-'.$diagnostic->id,
                'battery-diagnostic:'.$diagnostic->id.':health-report:'.($diagnostic->updated_at?->timestamp ?? $diagnostic->id),
            );
            if (data_get($log->metadata, 'document.path') !== $whatsappPath) {
                $disk->delete($whatsappPath);
            }
        } catch (\Throwable $exception) {
            $disk->delete($whatsappPath);
            throw $exception;
        }

        return back()->with('success', 'Battery health report queued for WhatsApp delivery. Delivery requires the customer’s active WhatsApp consent.');
    }

}
