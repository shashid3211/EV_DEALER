<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Battery Health Report BHR-{{ $diagnostic->id }}</title>
<style>
@page { margin: 30px 34px; }
body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 10px; }
.header { border-bottom: 3px solid #0f766e; padding-bottom: 14px; margin-bottom: 18px; }
.brand { font-size: 19px; font-weight: bold; color: #0f766e; }
h1 { font-size: 17px; margin: 8px 0 0; }
h2 { font-size: 12px; margin: 18px 0 8px; color: #0f766e; }
table { width: 100%; border-collapse: collapse; }
td, th { border: 1px solid #d8e0e8; padding: 7px; text-align: left; }
th { background: #eef5f4; }
.meta td { border: 0; padding: 4px 0; vertical-align: top; }
.value { font-weight: bold; }
.note { margin-top: 18px; padding: 10px; background: #f2f6f8; color: #475467; line-height: 1.5; }
.footer { position: fixed; bottom: -12px; color: #667085; font-size: 8px; }
</style>
</head>
<body>
<div class="header">
<div class="brand">{{ config('app.name', 'EV Dealership') }}</div>
<h1>BATTERY HEALTH CHECK-UP REPORT</h1>
<div>Report reference: BHR-{{ $diagnostic->id }}</div>
</div>
<table class="meta">
<tr><td width="50%"><strong>Customer</strong><br>{{ $vehicle->customer?->business_name ?: trim(($vehicle->customer?->first_name ?? '').' '.($vehicle->customer?->last_name ?? '')) ?: '—' }}</td>
<td width="50%"><strong>Inspection date</strong><br>{{ optional($diagnostic->measured_at)->format('d-m-Y H:i') }}</td></tr>
<tr><td><strong>Vehicle</strong><br>{{ $vehicle->variant?->vehicleModel?->brand?->name }} {{ $vehicle->variant?->vehicleModel?->name }} {{ $vehicle->variant?->name }}</td>
<td><strong>Chassis / VIN</strong><br>{{ $vehicle->chassis_number ?: $vehicle->vin ?: '—' }}</td></tr>
<tr><td><strong>Battery serial</strong><br>{{ $diagnostic->component?->serial_number ?: '—' }}</td>
<td><strong>Battery model</strong><br>{{ $diagnostic->component?->model_number ?: '—' }}</td></tr>
<tr><td><strong>Rated capacity</strong><br>{{ $diagnostic->component?->rated_capacity_kwh !== null ? $diagnostic->component->rated_capacity_kwh.' kWh' : 'Not recorded' }}</td>
<td><strong>Diagnostic type</strong><br>{{ ucwords(str_replace('_', ' ', $diagnostic->diagnostic_type)) }}</td></tr>
</table>
<h2>Recorded battery measurements</h2>
<table>
<thead><tr><th>Measurement</th><th>Recorded value</th><th>Measurement</th><th>Recorded value</th></tr></thead>
<tbody>
<tr><td>State of Health (SOH)</td><td class="value">{{ $diagnostic->state_of_health_percent !== null ? $diagnostic->state_of_health_percent.'%' : 'Not recorded' }}</td><td>State of Charge (SOC)</td><td class="value">{{ $diagnostic->state_of_charge_percent !== null ? $diagnostic->state_of_charge_percent.'%' : 'Not recorded' }}</td></tr>
<tr><td>Cycle count</td><td>{{ $diagnostic->cycle_count ?? 'Not recorded' }}</td><td>Pack voltage</td><td>{{ $diagnostic->pack_voltage !== null ? $diagnostic->pack_voltage.' V' : 'Not recorded' }}</td></tr>
<tr><td>Minimum cell voltage</td><td>{{ $diagnostic->min_cell_voltage !== null ? $diagnostic->min_cell_voltage.' V' : 'Not recorded' }}</td><td>Maximum cell voltage</td><td>{{ $diagnostic->max_cell_voltage !== null ? $diagnostic->max_cell_voltage.' V' : 'Not recorded' }}</td></tr>
<tr><td>Minimum temperature</td><td>{{ $diagnostic->temperature_min_c !== null ? $diagnostic->temperature_min_c.' °C' : 'Not recorded' }}</td><td>Maximum temperature</td><td>{{ $diagnostic->temperature_max_c !== null ? $diagnostic->temperature_max_c.' °C' : 'Not recorded' }}</td></tr>
</tbody></table>
<h2>BMS fault codes</h2>
<p>{{ count($diagnostic->bms_fault_codes ?? []) ? implode(', ', $diagnostic->bms_fault_codes) : 'No fault codes recorded' }}</p>
<h2>Technician observations</h2>
<p>{{ $diagnostic->technician_notes ?: 'No technician notes recorded.' }}</p>
<div class="note">This report reproduces the diagnostic values recorded in the dealership system for the inspection shown above. Fields marked “Not recorded” were not supplied in that diagnostic entry. This report does not independently test or certify battery condition and does not replace the battery manufacturer's diagnostic procedure.</div>
<div class="footer">System-generated report · BHR-{{ $diagnostic->id }}</div>
</body></html>