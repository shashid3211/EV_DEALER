<?php
namespace Database\Seeders;

use App\Models\DocumentSequence;
use Illuminate\Database\Seeder;

class WarrantyDocumentSequenceSeeder extends Seeder
{
    public function run(): void
    {
        DocumentSequence::firstOrCreate(
            ['document_type' => 'warranty_claim'],
            ['prefix' => 'WC-', 'padding' => 6, 'next_number' => 1],
        );
    }
}
