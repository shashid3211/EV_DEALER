<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceJobCard extends Model
{
    protected $fillable = [
        'job_card_number', 'service_appointment_id', 'customer_id', 'vehicle_id',
        'odometer_km', 'battery_soc_percent', 'customer_complaint',
        'technician_id', 'service_advisor_id', 'status', 'received_at',
        'diagnosis_notes', 'repair_started_at', 'repair_completed_at',
        'qc_status', 'qc_notes', 'closed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'odometer_km' => 'decimal:2', 'battery_soc_percent' => 'decimal:2',
            'received_at' => 'datetime', 'repair_started_at' => 'datetime',
            'repair_completed_at' => 'datetime', 'closed_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo { return $this->belongsTo(ServiceAppointment::class, 'service_appointment_id'); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function technician(): BelongsTo { return $this->belongsTo(User::class, 'technician_id'); }
    public function advisor(): BelongsTo { return $this->belongsTo(User::class, 'service_advisor_id'); }
    public function complaints(): HasMany { return $this->hasMany(ServiceJobComplaint::class); }
    public function diagnosisItems(): HasMany { return $this->hasMany(ServiceDiagnosisItem::class); }
    public function estimateItems(): HasMany { return $this->hasMany(ServiceEstimateItem::class); }
    public function parts(): HasMany { return $this->hasMany(ServicePartConsumption::class); }
    public function labour(): HasMany { return $this->hasMany(ServiceLabourOperation::class); }
    public function updates(): HasMany { return $this->hasMany(ServiceJobUpdate::class); }
    public function invoice(): HasMany { return $this->hasMany(ServiceInvoice::class); }
}
