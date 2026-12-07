<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pdi_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_model_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('pdi_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pdi_template_id')->constrained()->cascadeOnDelete();
            $table->string('section', 100);
            $table->string('inspection_point', 240);
            $table->text('instructions')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('vehicle_pdis', function (Blueprint $table) {
            $table->id();
            $table->string('pdi_number', 40)->unique();
            $table->foreignId('sales_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('pdi_template_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('in_progress')->index();
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('overall_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_pdi_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_pdi_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pdi_template_item_id')->constrained()->restrictOnDelete();
            $table->string('result', 30)->default('pending');
            $table->string('observed_value', 500)->nullable();
            $table->text('remarks')->nullable();
            $table->text('corrective_action')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_at')->nullable();
            $table->timestamps();
            $table->unique(['vehicle_pdi_id', 'pdi_template_item_id'], 'pdi_result_item_unique');
        });

        Schema::create('sales_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('sales_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->date('invoice_date');
            $table->string('status', 30)->default('issued')->index();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('taxable_total', 14, 2);
            $table->decimal('cgst_total', 14, 2)->default(0);
            $table->decimal('sgst_total', 14, 2)->default(0);
            $table->decimal('igst_total', 14, 2)->default(0);
            $table->decimal('cess_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2);
            $table->decimal('amount_received', 14, 2)->default(0);
            $table->decimal('balance_due', 14, 2)->default(0);
            $table->string('place_of_supply', 100)->nullable();
            $table->string('customer_gstin', 15)->nullable();
            $table->json('billing_snapshot')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('issued_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sales_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description', 240);
            $table->string('hsn_sac', 20)->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('taxable_value', 14, 2);
            $table->decimal('tax_rate', 6, 3)->default(0);
            $table->decimal('cgst_amount', 14, 2)->default(0);
            $table->decimal('sgst_amount', 14, 2)->default(0);
            $table->decimal('igst_amount', 14, 2)->default(0);
            $table->decimal('cess_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('sales_invoice_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_invoice_id')->constrained()->restrictOnDelete();
            $table->string('receipt_number', 40)->unique();
            $table->date('payment_date');
            $table->decimal('amount', 14, 2);
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->string('transaction_reference', 120)->nullable();
            $table->string('status', 30)->default('recorded');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vehicle_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_number', 40)->unique();
            $table->foreignId('sales_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('sales_invoice_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->string('handover_status', 30)->default('scheduled')->index();
            $table->boolean('customer_name_acknowledged')->default(false);
            $table->string('customer_signature_path')->nullable();
            $table->decimal('odometer_km', 10, 2)->nullable();
            $table->boolean('charger_accessories_handed_over')->default(false);
            $table->boolean('documents_handed_over')->default(false);
            $table->text('handover_notes')->nullable();
            $table->foreignId('delivered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vehicle_warranties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('sales_invoice_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_delivery_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('warranty_policy_id')->constrained()->restrictOnDelete();
            $table->string('warranty_number', 40)->unique();
            $table->dateTime('activated_at');
            $table->date('vehicle_coverage_start');
            $table->date('vehicle_coverage_end');
            $table->date('battery_coverage_start')->nullable();
            $table->date('battery_coverage_end')->nullable();
            $table->date('motor_coverage_start')->nullable();
            $table->date('motor_coverage_end')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->string('activation_source', 40)->default('delivery');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'vehicle_warranties', 'vehicle_deliveries', 'sales_invoice_receipts',
            'sales_invoice_lines', 'sales_invoices', 'vehicle_pdi_results',
            'vehicle_pdis', 'pdi_template_items', 'pdi_templates',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
