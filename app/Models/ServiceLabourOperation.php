<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceLabourOperation extends Model
{
    protected $fillable = [
        'service_job_card_id', 'operation_code', 'description',
        'technician_id', 'hours', 'hourly_rate', 'amount', 'status',
    ];
    protected function casts(): array
    {
        return ['hours' => 'decimal:2', 'hourly_rate' => 'decimal:2', 'amount' => 'decimal:2'];
    }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
    public function technician(): BelongsTo { return $this->belongsTo(User::class, 'technician_id'); }
}
