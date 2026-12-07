<?php

namespace Database\Seeders;

use App\Models\DocumentSequence;
use Illuminate\Database\Seeder;

class DocumentSequenceSeeder extends Seeder
{
    public function run(): void
    {
        $sequences = [
            ['document_type' => 'booking', 'prefix' => 'BKG-', 'padding' => 6],
            ['document_type' => 'booking_payment', 'prefix' => 'BPR-', 'padding' => 6],
            ['document_type' => 'booking_refund', 'prefix' => 'BRF-', 'padding' => 6],
            ['document_type' => 'customer', 'prefix' => 'CUS-', 'padding' => 6],
            ['document_type' => 'goods_receipt', 'prefix' => 'GRN-', 'padding' => 6],
            ['document_type' => 'job_card', 'prefix' => 'JC-', 'padding' => 6],
            ['document_type' => 'lead', 'prefix' => 'LED-', 'padding' => 6],
            ['document_type' => 'pdi', 'prefix' => 'PDI-', 'padding' => 6],
            ['document_type' => 'purchase_order', 'prefix' => 'PO-', 'padding' => 6],
            ['document_type' => 'quotation', 'prefix' => 'QUO-', 'padding' => 6],
            ['document_type' => 'sales_invoice', 'prefix' => 'INV-', 'padding' => 6],
            ['document_type' => 'sales_invoice_receipt', 'prefix' => 'IR-', 'padding' => 6],
            ['document_type' => 'sales_order', 'prefix' => 'SO-', 'padding' => 6],
            ['document_type' => 'service_appointment', 'prefix' => 'SA-', 'padding' => 6],
            ['document_type' => 'service_invoice', 'prefix' => 'SINV-', 'padding' => 6],
            ['document_type' => 'service_job_card', 'prefix' => 'JC-', 'padding' => 6],
            ['document_type' => 'service_receipt', 'prefix' => 'SR-', 'padding' => 6],
            ['document_type' => 'supplier_payment', 'prefix' => 'SP-', 'padding' => 6],
            ['document_type' => 'test_ride', 'prefix' => 'TR-', 'padding' => 6],
            ['document_type' => 'vehicle_delivery', 'prefix' => 'DLV-', 'padding' => 6],
            ['document_type' => 'warranty', 'prefix' => 'WAR-', 'padding' => 6],
        ];

        foreach ($sequences as $sequence) {
            DocumentSequence::firstOrCreate(
                ['document_type' => $sequence['document_type']],
                ['prefix' => $sequence['prefix'], 'padding' => $sequence['padding'], 'next_number' => 1],
            );
        }
    }
}
