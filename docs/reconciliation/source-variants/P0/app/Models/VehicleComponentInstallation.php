<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleComponentInstallation extends Model
{
    protected $fillable = [
        'vehicle_id', 'component_type', 'component_serial_number',
        'manufacturer', 'installed_at', 'removed_at',
        'installation_job_card_id', 'removal_job_card_id', 'removal_reason',
        'warranty_start_date', 'warranty_end_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'installed_at' => 'date',
            'removed_at' => 'date',
            'warranty_start_date' => 'date',
            'warranty_end_date' => 'date',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
