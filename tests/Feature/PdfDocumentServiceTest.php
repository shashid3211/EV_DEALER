<?php

use App\Models\Customer;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Services\PdfDocumentService;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

it('renders a quotation PDF into private storage', function () {
    $customer = new Customer([
        'business_name' => 'EV Customer Pvt Ltd',
        'first_name' => 'Test',
        'last_name' => 'Customer',
        'phone' => '9876543210',
        'email' => 'customer@example.test',
    ]);

    $quotation = new Quotation([
        'quotation_number' => 'QUO-TEST-001',
        'status' => 'approved',
        'subtotal' => 100000,
        'discount_total' => 5000,
        'tax_total' => 0,
        'grand_total' => 95000,
        'notes' => 'Test quotation',
    ]);
    $quotation->setRelation('customer', $customer);
    $quotation->setRelation('items', collect([
        new QuotationItem([
            'description' => 'Electric vehicle',
            'quantity' => 1,
            'unit_price' => 100000,
            'discount_amount' => 5000,
            'line_total' => 95000,
        ]),
    ]));

    $path = app(PdfDocumentService::class)->store(
        'documents.sales.quotation',
        ['quotation' => $quotation],
        'generated-documents/quotations',
    );

    expect($path)->toStartWith('generated-documents/quotations/')
        ->and(Storage::disk('local')->exists($path))->toBeTrue()
        ->and(Storage::disk('local')->get($path))->toStartWith('%PDF-');
});

it('renders a sales invoice PDF with tax and balance information', function () {
    $customer = new Customer([
        'business_name' => 'EV Customer Pvt Ltd',
        'first_name' => 'Test',
        'last_name' => 'Customer',
        'phone' => '9876543210',
        'gstin' => '29ABCDE1234F1Z5',
    ]);

    $invoice = new SalesInvoice([
        'invoice_number' => 'INV-TEST-001',
        'invoice_date' => '2026-12-08',
        'subtotal' => 100000,
        'discount_total' => 0,
        'cgst_total' => 9000,
        'sgst_total' => 9000,
        'igst_total' => 0,
        'cess_total' => 0,
        'grand_total' => 118000,
        'amount_received' => 50000,
        'balance_due' => 68000,
        'billing_snapshot' => ['customer_name' => 'EV Customer Pvt Ltd'],
    ]);
    $invoice->setRelation('customer', $customer);
    $invoice->setRelation('vehicle', null);
    $invoice->setRelation('lines', collect([
        new SalesInvoiceLine([
            'description' => 'Electric vehicle',
            'hsn_sac' => '8703',
            'quantity' => 1,
            'unit_price' => 100000,
            'taxable_value' => 100000,
            'line_total' => 118000,
        ]),
    ]));

    $path = app(PdfDocumentService::class)->store(
        'documents.sales.invoice',
        ['invoice' => $invoice],
        'generated-documents/sales-invoices',
    );

    expect(Storage::disk('local')->exists($path))->toBeTrue()
        ->and(Storage::disk('local')->get($path))->toStartWith('%PDF-');
});
