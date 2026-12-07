<?php

namespace Database\Seeders;

use App\Models\DocumentSequence;
use Illuminate\Database\Seeder;

class DeliveryDocumentSequenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['document_type' => 'pdi', 'prefix' => 'PDI-', 'padding' => 6],
            ['document_type' => 'sales_invoice', 'prefix' => 'INV-', 'padding' => 6],
            ['document_type' => 'sales_invoice_receipt', 'prefix' => 'IR-', 'padding' => 6],
            ['document_type' => 'vehicle_delivery', 'prefix' => 'DLV-', 'padding' => 6],
            ['document_type' => 'warranty', 'prefix' => 'WAR-', 'padding' => 6],
        ] as $sequence) {
            DocumentSequence::firstOrCreate(
                ['document_type' => $sequence['document_type']],
                [...$sequence, 'next_number' => 1],
            );
        }
    }
}
