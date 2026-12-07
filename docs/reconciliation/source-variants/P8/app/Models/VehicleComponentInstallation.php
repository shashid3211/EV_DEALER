<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleComponentInstallation extends Model
{
    protected $fillable = [
        'vehicle_id', 'vehicle_component_id', 'component_role',
        'installed_at', 'installed_odometer_km', 'removed_at',
        'removed_odometer_km', 'installation_reason', 'removal_reason',
        'installed_by', 'removed_by', 'service_job_card_id', 'is_current',
    ];

    protected function casts(): array
    {
        return [
            'installed_at' => 'datetime', 'removed_at' => 'datetime',
            'installed_odometer_km' => 'decimal:2',
            'removed_odometer_km' => 'decimal:2', 'is_current' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function component(): BelongsTo { return $this->belongsTo(VehicleComponent::class, 'vehicle_component_id'); }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
}
