<?php
namespace App\Http\Controllers;

use App\Models\ServiceAppointment;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\ServiceAppointmentSource;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ServiceAppointmentController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('service.appointments.view'), 403);
        return Inertia::render('Service/Appointments/Index', [
            'appointments' => ServiceAppointment::with(['customer', 'vehicle'])
                ->latest('scheduled_at')->paginate(25)->withQueryString(),
            'customerOptions' => Customer::query()->where('is_active', true)->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'business_name', 'phone']),
            'appointmentSourceOptions' => ServiceAppointmentSource::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'vehicleOptions' => Vehicle::query()->with('variant.vehicleModel.brand')->whereIn('status', ['in_stock', 'delivered', 'in_service'])->orderBy('chassis_number')->get(['id', 'vehicle_variant_id', 'current_customer_id', 'chassis_number', 'vin', 'status']),
        ]);
    }

    public function store(Request $request, DocumentNumberService $numbers, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.appointments.manage'), 403);
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')->where(fn ($query) => $query
                ->where('current_customer_id', $request->input('customer_id'))
                ->whereIn('status', ['delivered', 'in_service']))],
            'scheduled_at' => ['required', 'date'],
            'complaint_summary' => ['required', 'string', 'max:2000'],
            'source' => ['required', 'string', Rule::exists('service_appointment_sources', 'code')->where(fn ($query) => $query->where('is_active', true))],
        ]);
        $appointment = DB::transaction(function () use ($request, $data, $numbers, $audit) {
            $appointment = ServiceAppointment::create([
                ...$data, 'appointment_number' => $numbers->next('service_appointment', 'SA-'),
                'status' => 'scheduled', 'created_by' => $request->user()->id,
            ]);
            $audit->record('service_appointment.created', $appointment, [], $appointment->toArray());
            return $appointment;
        });
        return to_route('service.appointments.index')->with('success', "Appointment {$appointment->appointment_number} created.");
    }

    public function cancel(Request $request, ServiceAppointment $appointment, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.appointments.manage'), 403);
        abort_unless($appointment->status === 'scheduled', 422);
        $old = $appointment->status;
        $appointment->update(['status' => 'cancelled']);
        $audit->record('service_appointment.cancelled', $appointment, ['status' => $old], ['status' => 'cancelled']);
        return back()->with('success', 'Appointment cancelled.');
    }
}
