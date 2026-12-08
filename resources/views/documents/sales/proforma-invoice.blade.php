<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Proforma Invoice PF-{{ $salesOrder->sales_order_number }}</title>
<style>
@page { margin: 28px 32px; }
body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 10px; }
.header { border-bottom: 3px solid #0f766e; padding-bottom: 13px; margin-bottom: 18px; }
.brand { font-size: 20px; font-weight: bold; color: #0f766e; }
h1 { font-size: 18px; margin: 7px 0 2px; }
.muted { color: #667085; }
.meta, .totals { width: 100%; border-collapse: collapse; }
.meta td { vertical-align: top; padding: 4px 0; }
.items { width: 100%; border-collapse: collapse; margin-top: 18px; }
.items th { background: #eef5f4; text-align: left; }
.items th, .items td { border: 1px solid #d7dce3; padding: 7px; }
.number { text-align: right; }
.totals { margin-top: 14px; width: 44%; margin-left: 56%; }
.totals td { padding: 5px; }
.grand { border-top: 1px solid #172033; font-weight: bold; font-size: 12px; }
.notice { margin-top: 24px; border: 1px solid #d5e5e2; background: #f2f8f7; padding: 11px; line-height: 1.5; }
.footer { position: fixed; bottom: -12px; color: #667085; font-size: 8px; }
</style>
</head>
<body>
<div class="header">
<div class="brand">{{ config('app.name', 'EV Dealership') }}</div>
<h1>PROFORMA INVOICE</h1>
<div class="muted">Preliminary sales document · Not a tax invoice</div>
</div>
<table class="meta">
<tr><td width="55%"><strong>Bill to</strong><br>
{{ $salesOrder->customer->business_name ?: trim(($salesOrder->customer->first_name ?? '').' '.($salesOrder->customer->last_name ?? '')) }}<br>
{{ $salesOrder->customer->phone }}<br>{{ $salesOrder->customer->email }}</td>
<td width="45%"><strong>Proforma No:</strong> PF-{{ $salesOrder->sales_order_number }}<br>
<strong>Sales order:</strong> {{ $salesOrder->sales_order_number }}<br>
<strong>Date:</strong> {{ optional($salesOrder->order_date)->format('d-m-Y') }}<br>
<strong>Booking:</strong> {{ $salesOrder->booking?->booking_number ?? '—' }}</td></tr>
<tr><td><strong>Vehicle</strong><br>{{ $salesOrder->vehicle?->variant?->vehicleModel?->brand?->name }} {{ $salesOrder->vehicle?->variant?->vehicleModel?->name }} {{ $salesOrder->vehicle?->variant?->name }}</td>
<td><strong>Chassis / VIN</strong><br>{{ $salesOrder->vehicle?->chassis_number ?: $salesOrder->vehicle?->vin ?: '—' }}</td></tr>
</table>
<table class="items">
<thead><tr><th width="6%">#</th><th>Description</th><th class="number" width="10%">Qty</th><th class="number" width="16%">Unit price (₹)</th><th class="number" width="15%">Discount (₹)</th><th class="number" width="17%">Line total (₹)</th></tr></thead>
<tbody>
@foreach ($salesOrder->items as $index => $item)
<tr><td>{{ $index + 1 }}</td><td>{{ $item->description }}</td><td class="number">{{ number_format((float) $item->quantity, 2) }}</td><td class="number">{{ number_format((float) $item->unit_price, 2) }}</td><td class="number">{{ number_format((float) $item->discount_amount, 2) }}</td><td class="number">{{ number_format((float) $item->line_total, 2) }}</td></tr>
@endforeach
</tbody></table>
<table class="totals">
<tr><td>Subtotal</td><td class="number">₹{{ number_format((float) $salesOrder->subtotal, 2) }}</td></tr>
<tr><td>Discount</td><td class="number">₹{{ number_format((float) $salesOrder->discount_total, 2) }}</td></tr>
<tr><td>Tax amount (as recorded)</td><td class="number">₹{{ number_format((float) $salesOrder->tax_total, 2) }}</td></tr>
<tr class="grand"><td>Estimated total (INR)</td><td class="number">₹{{ number_format((float) $salesOrder->grand_total, 2) }}</td></tr>
</table>
<div class="notice"><strong>Important:</strong> This is a proforma invoice issued for preliminary information only. It is not a tax invoice, payment receipt, or demand for input tax credit. Final tax invoice and applicable tax details will be issued separately at the appropriate stage.</div>
<div class="footer">System-generated proforma invoice · PF-{{ $salesOrder->sales_order_number }}</div>
</body></html>