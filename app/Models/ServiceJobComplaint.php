<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceJobComplaint extends Model
{
    protected $fillable = ['service_job_card_id', 'complaint', 'priority', 'customer_confirmed'];
    protected function casts(): array { return ['customer_confirmed' => 'boolean']; }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
}
