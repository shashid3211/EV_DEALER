<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceDiagnosisItem extends Model
{
    protected $fillable = [
        'service_job_card_id', 'system_area', 'finding', 'severity',
        'recommended_action', 'diagnosed_by', 'diagnosed_at',
    ];
    protected function casts(): array { return ['diagnosed_at' => 'datetime']; }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
}
