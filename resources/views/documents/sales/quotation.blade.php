<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quotation {{ $quotation->quotation_number }}</title>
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
        <div class="muted">Sales quotation</div>
    </div>
    <table class="meta">
        <tr>
            <td width="55%">
                <strong>Quotation to</strong><br>
                {{ $quotation->customer->business_name ?: trim($quotation->customer->first_name.' '.$quotation->customer->last_name) }}<br>
                {{ $quotation->customer->phone }}<br>
                {{ $quotation->customer->email }}
            </td>
            <td width="45%">
                <strong>Quotation No:</strong> {{ $quotation->quotation_number }}<br>
                <strong>Issue date:</strong> {{ optional($quotation->created_at)->format('d-m-Y') }}<br>
                <strong>Valid until:</strong> {{ optional($quotation->valid_until)->format('d-m-Y') }}<br>
                <strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $quotation->status)) }}
            </td>
        </tr>
    </table>
    <table class="items">
        <thead>
            <tr>
                <th width="5%">#</th><th>Description</th><th class="number" width="10%">Qty</th>
                <th class="number" width="16%">Unit price</th><th class="number" width="15%">Discount</th>
                <th class="number" width="16%">Line total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quotation->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->description ?: ($item->variant?->vehicleModel?->brand?->name.' '.$item->variant?->vehicleModel?->name.' '.$item->variant?->name) }}</td>
                    <td class="number">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="number">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="number">{{ number_format((float) $item->discount_amount, 2) }}</td>
                    <td class="number">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table class="totals">
        <tr><td>Subtotal</td><td class="number">{{ number_format((float) $quotation->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="number">{{ number_format((float) $quotation->discount_total, 2) }}</td></tr>
        <tr><td>Tax</td><td class="number">{{ number_format((float) $quotation->tax_total, 2) }}</td></tr>
        <tr class="grand"><td>Grand total (INR)</td><td class="number">{{ number_format((float) $quotation->grand_total, 2) }}</td></tr>
    </table>
    @if ($quotation->notes)
        <div class="notes"><strong>Notes</strong><br>{{ $quotation->notes }}</div>
    @endif
    <div class="footer">This is a system-generated quotation. Final supply is subject to the approved quotation and applicable terms.</div>
</body>
</html>
