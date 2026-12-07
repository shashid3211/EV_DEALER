<?php

namespace Database\Seeders;

use App\Models\DocumentSequence;
use Illuminate\Database\Seeder;

class SalesDocumentSequenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['document_type' => 'booking_payment', 'prefix' => 'BPR-', 'padding' => 6],
            ['document_type' => 'booking_refund', 'prefix' => 'BRF-', 'padding' => 6],
            ['document_type' => 'sales_order', 'prefix' => 'SO-', 'padding' => 6],
        ] as $sequence) {
            DocumentSequence::firstOrCreate(
                ['document_type' => $sequence['document_type']],
                [...$sequence, 'next_number' => 1],
            );
        }
    }
}
