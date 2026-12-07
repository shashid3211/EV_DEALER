<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyClaimDocument extends Model
{
    protected $fillable = [
        'warranty_claim_id', 'document_type', 'disk', 'path',
        'original_name', 'mime_type', 'file_size', 'uploaded_by',
    ];
    public function claim(): BelongsTo { return $this->belongsTo(WarrantyClaim::class, 'warranty_claim_id'); }
}
