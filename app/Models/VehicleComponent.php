<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleComponent extends Model
{
    protected $fillable = [
        'component_type', 'manufacturer_id', 'brand_id', 'model_number',
        'serial_number', 'part_number', 'rated_capacity_kwh', 'voltage',
        'chemistry', 'manufactured_at', 'received_at', 'status', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'rated_capacity_kwh' => 'decimal:3', 'voltage' => 'decimal:2',
            'manufactured_at' => 'date', 'received_at' => 'date',
            'metadata' => 'array',
        ];
    }

    public function installations(): HasMany { return $this->hasMany(VehicleComponentInstallation::class, 'vehicle_component_id'); }
    public function diagnostics(): HasMany { return $this->hasMany(BatteryDiagnostic::class, 'vehicle_component_id'); }
}
