<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Service Invoice {{ $invoice->invoice_number }}</title>
<style>
@page { margin: 28px 32px; } body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 9px; }
.header { border-bottom: 2px solid #172033; padding-bottom: 12px; margin-bottom: 16px; } .brand { font-size: 20px; font-weight: bold; }
h2 { font-size: 15px; margin: 0 0 8px; } table.meta, table.items, table.totals { width: 100%; border-collapse: collapse; }
.meta td { vertical-align: top; padding: 3px 0; } .items { margin-top: 16px; } .items th { background: #eef1f5; text-align: left; }
.items th, .items td { border: 1px solid #d7dce3; padding: 6px; } .number { text-align: right; }
.totals { margin-top: 12px; width: 48%; margin-left: 52%; } .totals td { padding: 4px; }
.grand { border-top: 1px solid #172033; font-weight: bold; font-size: 11px; } .footer { position: fixed; bottom: -12px; color: #667085; font-size: 8px; }
</style></head><body>
<div class="header"><div class="brand">{{ config('app.name', 'EV Dealership') }}</div><h2>SERVICE INVOICE</h2></div>
<table class="meta"><tr><td width="55%"><strong>Bill to</strong><br>{{ $invoice->customer->business_name ?: trim($invoice->customer->first_name.' '.$invoice->customer->last_name) }}<br>{{ $invoice->customer->address }}<br>{{ $invoice->customer->phone }}<br>{{ $invoice->customer->email }}</td>
<td width="45%"><strong>Invoice No:</strong> {{ $invoice->invoice_number }}<br><strong>Invoice date:</strong> {{ optional($invoice->invoice_date)->format('d-m-Y') }}<br><strong>Job card:</strong> {{ $invoice->jobCard?->job_card_number ?: '—' }}<br><strong>Vehicle chassis:</strong> {{ $invoice->vehicle?->chassis_number ?: '—' }}<br><strong>Odometer:</strong> {{ number_format((float) ($invoice->jobCard?->odometer_km ?? 0), 0) }} km</td></tr></table>
<table class="items"><thead><tr><th width="5%">#</th><th>Description</th><th>Type</th><th class="number">Qty</th><th class="number">Rate</th><th class="number">Tax rate</th><th class="number">Tax</th><th class="number">Total</th></tr></thead><tbody>
@foreach ($invoice->lines as $index => $line)
<tr><td>{{ $index + 1 }}</td><td>{{ $line->description }}</td><td>{{ ucfirst($line->item_type) }}</td><td class="number">{{ number_format((float) $line->quantity, 2) }}</td><td class="number">{{ number_format((float) $line->unit_rate, 2) }}</td><td class="number">{{ number_format((float) $line->tax_rate, 2) }}%</td><td class="number">{{ number_format((float) $line->tax_amount, 2) }}</td><td class="number">{{ number_format((float) $line->line_total, 2) }}</td></tr>
@endforeach
</tbody></table><table class="totals"><tr><td>Subtotal</td><td class="number">{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
<tr><td>Discount</td><td class="number">{{ number_format((float) $invoice->discount_total, 2) }}</td></tr><tr><td>Tax</td><td class="number">{{ number_format((float) $invoice->tax_total, 2) }}</td></tr>
<tr class="grand"><td>Grand total (INR)</td><td class="number">{{ number_format((float) $invoice->grand_total, 2) }}</td></tr><tr><td>Amount received</td><td class="number">{{ number_format((float) $invoice->amount_received, 2) }}</td></tr><tr><td>Balance due</td><td class="number">{{ number_format((float) $invoice->balance_due, 2) }}</td></tr></table>
<div class="footer">This is a service invoice generated from the recorded job card and approved estimate.</div></body></html>