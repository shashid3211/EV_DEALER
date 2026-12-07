<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleComponentInstallation extends Model
{
    protected $fillable = [
        'vehicle_id', 'component_type', 'component_serial_number', 'manufacturer',
        'vehicle_component_id', 'component_role', 'installed_at', 'installed_odometer_km',
        'removed_at', 'removed_odometer_km', 'installation_reason', 'removal_reason',
        'installation_job_card_id', 'removal_job_card_id', 'service_job_card_id',
        'warranty_start_date', 'warranty_end_date', 'installed_by', 'removed_by',
        'is_current', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'installed_at' => 'date', 'removed_at' => 'date',
            'warranty_start_date' => 'date', 'warranty_end_date' => 'date',
            'installed_odometer_km' => 'decimal:2',
            'removed_odometer_km' => 'decimal:2', 'is_current' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function component(): BelongsTo { return $this->belongsTo(VehicleComponent::class, 'vehicle_component_id'); }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
}
