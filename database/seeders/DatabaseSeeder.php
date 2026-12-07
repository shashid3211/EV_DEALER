<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            CrmPermissionSeeder::class,
            ProcurementInventoryPermissionSeeder::class,
            SalesPermissionSeeder::class,
            DeliverySalesPermissionSeeder::class,
            ServicePermissionSeeder::class,
            PartInventoryPermissionSeeder::class,
            WarrantyComponentPermissionSeeder::class,
            CustomerSupportPermissionSeeder::class,
            OperationalRbacMatrixSeeder::class,
            DocumentSequenceSeeder::class,
            SalesDocumentSequenceSeeder::class,
            DeliveryDocumentSequenceSeeder::class,
            ServiceDocumentSequenceSeeder::class,
            WarrantyDocumentSequenceSeeder::class,
            PartInventoryDocumentSequenceSeeder::class,
            OwnerAccountSeeder::class,
        ]);
    }
}
