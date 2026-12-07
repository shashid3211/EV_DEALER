<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceJobUpdate extends Model
{
    protected $fillable = ['service_job_card_id', 'status', 'message', 'visible_to_customer', 'created_by'];
    protected function casts(): array { return ['visible_to_customer' => 'boolean']; }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
}
