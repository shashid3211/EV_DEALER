<?php
namespace Database\Seeders;

use App\Models\DocumentSequence;
use Illuminate\Database\Seeder;

class PartInventoryDocumentSequenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['document_type' => 'part_stock_movement', 'prefix' => 'PSM-'],
            ['document_type' => 'part_reservation', 'prefix' => 'PR-'],
            ['document_type' => 'part_stock_transfer', 'prefix' => 'PST-'],
            ['document_type' => 'part_stock_count', 'prefix' => 'PSC-'],
            ['document_type' => 'supplier_part_return', 'prefix' => 'SPR-'],
        ] as $row) {
            DocumentSequence::firstOrCreate(
                ['document_type' => $row['document_type']],
                ['prefix' => $row['prefix'], 'padding' => 6, 'next_number' => 1],
            );
        }
    }
}
