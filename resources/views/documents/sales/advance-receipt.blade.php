<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Advance Receipt {{ $payment->receipt_number }}</title>
<style>
@page { margin: 34px 38px; } body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 10px; }
.header { border-bottom: 2px solid #172033; padding-bottom: 14px; margin-bottom: 22px; } .brand { font-size: 20px; font-weight: bold; }
.title { font-size: 16px; font-weight: bold; margin-top: 10px; } .muted { color: #667085; }
.meta { width: 100%; border-collapse: collapse; margin-top: 14px; } .meta td { vertical-align: top; padding: 5px 0; }
.amount { margin: 26px 0; padding: 18px; background: #f2f5f8; border: 1px solid #d7dce3; }
.amount .value { font-size: 22px; font-weight: bold; margin-top: 6px; }
.details { width: 100%; border-collapse: collapse; margin-top: 14px; } .details td { padding: 8px; border-bottom: 1px solid #e3e7ed; }
.footer { margin-top: 34px; color: #667085; font-size: 8px; }
</style></head><body>
<div class="header"><div class="brand">{{ config('app.name', 'EV Dealership') }}</div><div class="title">ADVANCE PAYMENT RECEIPT</div><div class="muted">Original receipt · Payment acknowledgement</div></div>
<table class="meta"><tr><td width="55%"><strong>Received from</strong><br>{{ $booking->customer->business_name ?: trim($booking->customer->first_name.' '.$booking->customer->last_name) }}<br>{{ $booking->customer->phone }}<br>{{ $booking->customer->email }}</td>
<td width="45%"><strong>Receipt No:</strong> {{ $payment->receipt_number }}<br><strong>Receipt date:</strong> {{ optional($payment->payment_date)->format('d-m-Y') }}<br><strong>Booking No:</strong> {{ $booking->booking_number }}<br><strong>Payment status:</strong> {{ ucfirst($payment->status) }}</td></tr></table>
<div class="amount"><div class="muted">Amount received (INR)</div><div class="value">₹ {{ number_format((float) $payment->amount, 2) }}</div></div>
<table class="details">
<tr><td width="35%">Payment method</td><td><strong>{{ $payment->paymentMethod?->name ?: '—' }}</strong></td></tr>
<tr><td>Transaction reference</td><td>{{ $payment->transaction_reference ?: '—' }}</td></tr>
<tr><td>Vehicle</td><td>{{ $booking->vehicle?->variant?->vehicleModel?->brand?->name }} {{ $booking->vehicle?->variant?->vehicleModel?->name }} {{ $booking->vehicle?->variant?->name }}</td></tr>
<tr><td>Chassis number</td><td>{{ $booking->vehicle?->chassis_number ?: '—' }}</td></tr>
<tr><td>Booking total</td><td>₹ {{ number_format((float) $booking->on_road_total, 2) }}</td></tr>
<tr><td>Total advance received</td><td>₹ {{ number_format((float) $booking->advance_received, 2) }}</td></tr>
<tr><td>Balance due</td><td>₹ {{ number_format((float) $booking->balance_due, 2) }}</td></tr>
</table>
<div class="footer">This receipt acknowledges only the payment recorded above. It is not a tax invoice. Please retain it for your records.</div>
</body></html>