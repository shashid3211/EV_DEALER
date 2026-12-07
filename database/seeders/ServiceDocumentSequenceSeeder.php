<?php
namespace Database\Seeders;

use App\Models\DocumentSequence;
use Illuminate\Database\Seeder;

class ServiceDocumentSequenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['document_type' => 'service_appointment', 'prefix' => 'SA-', 'padding' => 6],
            ['document_type' => 'service_job_card', 'prefix' => 'JC-', 'padding' => 6],
            ['document_type' => 'service_invoice', 'prefix' => 'SINV-', 'padding' => 6],
            ['document_type' => 'service_receipt', 'prefix' => 'SR-', 'padding' => 6],
        ] as $row) {
            DocumentSequence::firstOrCreate(
                ['document_type' => $row['document_type']],
                [...$row, 'next_number' => 1],
            );
        }
    }
}
