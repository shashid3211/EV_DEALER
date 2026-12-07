# P7 coverage and integration blockers

## Source included
- Appointment create/list/cancel with document numbering and audit.
- Vehicle reception and job card creation; duplicate appointment job-card protection.
- Customer complaints, odometer and battery state-of-charge capture.
- Diagnosis findings with system area and severity.
- Estimate lines with discount/tax arithmetic and customer approval/rejection gate.
- Technician assignment only after customer approval.
- Repair start and customer-visible/internal progress updates.
- QC submission, pass or rework decision.
- Spare-part issue through the P9 location/bin ledger, with stock movement traceability.
- Full issue reversal to the original location/bin, blocked after QC/invoicing and protected against duplicate reversal.
- Service invoice issuance only after QC pass and approved estimate.
- Service invoice receipts and outstanding balance update under row lock.
- Role permission declarations and document sequences.

## Explicitly incomplete
- Partial returns, quantity-specific return records, approval controls and financial/cost reconciliation remain incomplete. The current reversal action returns the full original issue quantity only.
- Labour catalogue CRUD, labour time clock, warranty-covered labour, service packages,
  periodic maintenance schedule, free-service entitlement and OEM labour standards.
- Customer-facing estimate acceptance link/OTP/signature and immutable approval evidence.
- Partial part returns, stock valuation/cost posting and approval for adjustments.
- EV diagnostics: battery SOH, cell voltage spread, BMS fault codes, controller/motor
  diagnostic readings, charger tests and component serial traceability.
- Warranty job flow and OEM claim settlement integration.
- Service invoice tax engine, print/PDF, credit note, refunds and receipt reversal.
- Appointment capacity/resource scheduling, technician workload board and notifications.
- Service history portal, customer SMS/WhatsApp/email integrations.
- UI pages, API resources, browser tests, MySQL integration and full regression.
- Decimal calculations currently use numeric casts/rounding in some service paths;
  replace with a single decimal-safe money/quantity service before production.
- P0–P6 dependencies, enum values, model relations, role names and stock APIs require
  integration review. No migrations/tests/builds were executed in this package.
