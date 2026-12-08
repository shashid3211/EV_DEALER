<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Repair Estimate {{ $jobCard->job_card_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 10px; }
        .header { border-bottom: 2px solid #172033; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 20px; font-weight: bold; }
        .muted { color: #667085; }
        .meta, .totals { width: 100%; border-collapse: collapse; }
        .meta td { vertical-align: top; padding: 3px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .items th { background: #eef1f5; text-align: left; }
        .items th, .items td { border: 1px solid #d7dce3; padding: 7px; }
        .number { text-align: right; }
        .totals { margin-top: 14px; width: 42%; margin-left: 58%; }
        .totals td { padding: 4px; }
        .grand { border-top: 1px solid #172033; font-weight: bold; font-size: 12px; }
        .notes { margin-top: 22px; white-space: pre-wrap; }
        .footer { position: fixed; bottom: -12px; color: #667085; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">{{ config('app.name', 'EV Dealership') }}</div>
        <div class="muted">Repair estimate</div>
    </div>
    <table class="meta">
        <tr>
            <td width="55%">
                <strong>Estimate for</strong><br>
                {{ $jobCard->customer->business_name ?: trim($jobCard->customer->first_name.' '.$jobCard->customer->last_name) }}<br>
                {{ $jobCard->customer->phone }}<br>
                {{ $jobCard->customer->email }}
            </td>
            <td width="45%">
                <strong>Job card:</strong> {{ $jobCard->job_card_number }}<br>
                <strong>Estimate date:</strong> {{ optional($jobCard->updated_at)->format('d-m-Y') }}<br>
                <strong>Vehicle:</strong> {{ $jobCard->vehicle?->variant?->vehicleModel?->brand?->name }} {{ $jobCard->vehicle?->variant?->vehicleModel?->name }} {{ $jobCard->vehicle?->variant?->name }}<br>
                <strong>Chassis:</strong> {{ $jobCard->vehicle?->chassis_number ?: '—' }}<br>
                <strong>Odometer:</strong> {{ number_format((float) $jobCard->odometer_km, 0) }} km
            </td>
        </tr>
    </table>
    @if ($jobCard->customer_complaint)
        <p><strong>Customer complaint:</strong> {{ $jobCard->customer_complaint }}</p>
    @endif
    @if ($jobCard->diagnosis_notes)
        <div class="notes"><strong>Diagnosis notes</strong><br>{{ $jobCard->diagnosis_notes }}</div>
    @endif
    <table class="items">
        <thead><tr><th width="5%">#</th><th>Description</th><th>Type</th><th class="number">Qty</th><th class="number">Rate</th><th class="number">Discount</th><th class="number">Tax</th><th class="number">Line total</th></tr></thead>
        <tbody>
            @foreach ($jobCard->estimateItems as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td><td>{{ $item->description }}</td><td>{{ ucfirst($item->item_type) }}</td>
                    <td class="number">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="number">{{ number_format((float) $item->unit_rate, 2) }}</td>
                    <td class="number">{{ number_format((float) $item->discount_amount, 2) }}</td>
                    <td class="number">{{ number_format((float) $item->tax_rate, 2) }}%</td>
                    <td class="number">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @php
        $subtotal = $jobCard->estimateItems->sum(fn ($item) => (float) $item->quantity * (float) $item->unit_rate);
        $discount = $jobCard->estimateItems->sum(fn ($item) => (float) $item->discount_amount);
        $total = $jobCard->estimateItems->sum(fn ($item) => (float) $item->line_total);
        $tax = $total - ($subtotal - $discount);
    @endphp
    <table class="totals">
        <tr><td>Subtotal</td><td class="number">{{ number_format($subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="number">{{ number_format($discount, 2) }}</td></tr>
        <tr><td>Tax</td><td class="number">{{ number_format($tax, 2) }}</td></tr>
        <tr class="grand"><td>Estimate total (INR)</td><td class="number">{{ number_format($total, 2) }}</td></tr>
    </table>
    <div class="footer">This is a repair estimate, not a tax invoice. Work is subject to customer approval and final inspection.</div>
</body>
</html>
