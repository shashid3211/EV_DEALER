<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarrantyClaim extends Model
{
    protected $fillable = [
        'claim_number', 'vehicle_warranty_id', 'warranty_policy_id',
        'vehicle_id', 'customer_id', 'service_job_card_id',
        'vehicle_component_id', 'claim_type', 'failure_date',
        'customer_complaint', 'diagnosis', 'requested_amount',
        'approved_amount', 'odometer_km', 'status', 'oem_reference', 'submitted_at',
        'decision_at', 'decision_notes', 'settled_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'failure_date' => 'date', 'submitted_at' => 'datetime',
            'decision_at' => 'datetime', 'settled_at' => 'datetime',
            'requested_amount' => 'decimal:2', 'approved_amount' => 'decimal:2', 'odometer_km' => 'decimal:2',
        ];
    }

    public function warranty(): BelongsTo { return $this->belongsTo(VehicleWarranty::class, 'vehicle_warranty_id'); }
    public function policy(): BelongsTo { return $this->belongsTo(WarrantyPolicy::class, 'warranty_policy_id'); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
    public function component(): BelongsTo { return $this->belongsTo(VehicleComponent::class, 'vehicle_component_id'); }
    public function documents(): HasMany { return $this->hasMany(WarrantyClaimDocument::class); }
    public function events(): HasMany { return $this->hasMany(WarrantyClaimEvent::class); }
}
