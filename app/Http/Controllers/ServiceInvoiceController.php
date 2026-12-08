<?php
namespace App\Http\Controllers;

use App\Models\ServiceInvoice;
use App\Models\ServiceJobCard;
use App\Models\ServiceInvoiceLine;
use App\Models\PaymentMethod;
use App\Services\AuditLogger;
use App\Services\DecimalAmount;
use App\Services\DocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceInvoiceController extends Controller
{
    public function show(Request $request, ServiceInvoice $invoice): Response
    {
        abort_unless($request->user()->can('service.invoices.view'), 403);
        $invoice->load(['customer', 'vehicle', 'lines', 'receipts.paymentMethod', 'jobCard']);
        return Inertia::render('Service/Invoices/Show', [
            'invoice' => $invoice,
            'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'requires_reference']),
        ]);
    }

    public function issue(Request $request, ServiceJobCard $jobCard, DocumentNumberService $numbers, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.invoices.issue'), 403);
        $invoice = DB::transaction(function () use ($request, $jobCard, $numbers, $audit) {
            $job = ServiceJobCard::query()->lockForUpdate()->findOrFail($jobCard->id);
            abort_unless($job->status === 'ready_for_invoice', 422, 'A passed QC is required before invoicing.');
            abort_if(ServiceInvoice::where('service_job_card_id', $job->id)->exists(), 422,
                'This job card already has an invoice.');

            $approved = $job->estimateItems()->where('approval_status', 'approved')->get();
            abort_if($approved->isEmpty(), 422, 'No customer-approved estimate items found.');

            $subtotalMinor = 0;
            $taxMinor = 0;
            foreach ($approved as $item) {
                $lineGross = DecimalAmount::toMinor($item->line_total);
                $taxable = max(0, DecimalAmount::toMinor($item->quantity) * DecimalAmount::toMinor($item->unit_rate)
                    - DecimalAmount::toMinor($item->discount_amount));
                $tax = (int) round($taxable * ((float) $item->tax_rate / 100));
                $subtotalMinor += $taxable;
                $taxMinor += $tax;
            }
            $grand = $subtotalMinor + $taxMinor;
            $invoice = ServiceInvoice::create([
                'invoice_number' => $numbers->next('service_invoice', 'SINV-'),
                'service_job_card_id' => $job->id, 'customer_id' => $job->customer_id,
                'vehicle_id' => $job->vehicle_id, 'invoice_date' => now()->toDateString(),
                'status' => 'issued',
                'subtotal' => DecimalAmount::fromMinor($subtotalMinor),
                'discount_total' => $approved->sum('discount_amount'),
                'tax_total' => DecimalAmount::fromMinor($taxMinor),
                'grand_total' => DecimalAmount::fromMinor($grand),
                'amount_received' => 0, 'balance_due' => DecimalAmount::fromMinor($grand),
                'issued_by' => $request->user()->id, 'issued_at' => now(),
            ]);

            foreach ($approved as $item) {
                $taxable = max(0, (float) $item->quantity * (float) $item->unit_rate - (float) $item->discount_amount);
                $tax = round($taxable * ((float) $item->tax_rate / 100), 2);
                ServiceInvoiceLine::create([
                    'service_invoice_id' => $invoice->id,
                    'description' => $item->description, 'item_type' => $item->item_type,
                    'quantity' => $item->quantity, 'unit_rate' => $item->unit_rate,
                    'tax_rate' => $item->tax_rate, 'tax_amount' => $tax,
                    'line_total' => $taxable + $tax,
                ]);
            }
            $job->update(['status' => 'invoiced']);
            $audit->record('service_invoice.issued', $invoice, [], $invoice->toArray());
            return $invoice;
        });
        return to_route('service.invoices.show', $invoice)->with('success', 'Service invoice issued.');
    }

    public function collect(Request $request, ServiceInvoice $invoice, DocumentNumberService $numbers, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.invoices.collect'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true)],
            'reference' => [
                'nullable', 'string', 'max:120',
                Rule::requiredIf(fn () => PaymentMethod::query()->whereKey($request->input('payment_method_id'))
                    ->where('is_active', true)->value('requires_reference')),
            ],
        ]);
        DB::transaction(function () use ($request, $invoice, $data, $numbers, $audit) {
            $locked = ServiceInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_unless(in_array($locked->status, ['issued', 'partially_paid'], true), 422);
            $amount = DecimalAmount::toMinor($data['amount']);
            $due = DecimalAmount::toMinor($locked->balance_due);
            abort_if($amount > $due, 422, 'Receipt exceeds outstanding amount.');
            $locked->receipts()->create([
                'receipt_number' => $numbers->next('service_receipt', 'SR-'),
                'payment_date' => $data['payment_date'],
                'amount' => DecimalAmount::fromMinor($amount),
                'payment_method_id' => $data['payment_method_id'],
                'reference' => $data['reference'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);
            $received = DecimalAmount::toMinor($locked->amount_received) + $amount;
            $newDue = $due - $amount;
            $locked->update([
                'amount_received' => DecimalAmount::fromMinor($received),
                'balance_due' => DecimalAmount::fromMinor($newDue),
                'status' => $newDue === 0 ? 'paid' : 'partially_paid',
            ]);
            $audit->record('service_invoice.receipt_recorded', $locked,
                ['balance_due' => DecimalAmount::fromMinor($due)],
                ['balance_due' => DecimalAmount::fromMinor($newDue)]);
        });
        return back()->with('success', 'Service payment recorded.');
    }
}
