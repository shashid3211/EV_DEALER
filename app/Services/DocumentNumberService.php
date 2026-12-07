<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentNumberService
{
    /**
     * Generates a gap-tolerant sequential business number inside the caller's
     * transaction. The sequence row is locked to prevent concurrent duplicates.
     */
    public function next(string $documentType, string $prefix, int $padding = 6): string
    {
        return DB::transaction(function () use ($documentType, $prefix, $padding) {
            $sequence = DocumentSequence::query()
                ->where('document_type', $documentType)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                throw new RuntimeException("Document sequence [{$documentType}] is not configured.");
            }

            $number = $sequence->next_number;
            $sequence->increment('next_number');

            return $prefix.str_pad((string) $number, $padding, '0', STR_PAD_LEFT);
        });
    }
}
