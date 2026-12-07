<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatteryDiagnostic extends Model
{
    protected $fillable = [
        'vehicle_id', 'vehicle_component_id', 'service_job_card_id',
        'diagnostic_type', 'state_of_health_percent', 'state_of_charge_percent',
        'cycle_count', 'pack_voltage', 'min_cell_voltage', 'max_cell_voltage',
        'temperature_min_c', 'temperature_max_c', 'bms_fault_codes',
        'technician_notes', 'measured_at', 'measured_by',
    ];

    protected function casts(): array
    {
        return [
            'state_of_health_percent' => 'decimal:2',
            'state_of_charge_percent' => 'decimal:2',
            'pack_voltage' => 'decimal:2', 'min_cell_voltage' => 'decimal:3',
            'max_cell_voltage' => 'decimal:3',
            'temperature_min_c' => 'decimal:2', 'temperature_max_c' => 'decimal:2',
            'bms_fault_codes' => 'array', 'measured_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function component(): BelongsTo { return $this->belongsTo(VehicleComponent::class, 'vehicle_component_id'); }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
}
