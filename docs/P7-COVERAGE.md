# P7 coverage and integration blockers

## Source included
- Administrator-managed service estimate catalogue for reusable labour and other estimate lines, with unique code, description, default unit rate, active/inactive lifecycle, settings UI, permission-protected CRUD and audit events. Feature-test source covers create/update/deactivate and denied access.
- Parts are deliberately excluded from this catalogue: workshop spare parts must continue to use the P9 spare-parts catalogue and stock ledger.
- Appointment create/list/cancel with document numbering and audit. Appointment intake sources (phone, walk-in, website, WhatsApp) are seeded as editable master records; active sources are supplied to the appointment form and validated server-side. Additional dealership-defined sources can be added, renamed or deactivated; existing appointment source codes remain stored as historical text values.
- Vehicle reception and job card creation; duplicate appointment job-card protection.
- Customer complaints, odometer and battery state-of-charge capture.
- Diagnosis findings with system area and severity.
- Estimate lines with discount/tax arithmetic and customer approval/rejection gate.
- Technician assignment only after customer approval.
- Repair start and customer-visible/internal progress updates.
- QC submission, pass or rework decision.
- Spare-part issue through the P9 location/bin ledger, with stock movement traceability.
- Partial/full issue returns to the original location/bin, with cumulative returned quantity, remaining-quantity validation, stock movement traceability, audit records and QC/invoice state restrictions.
- Service invoice issuance only after QC pass and approved estimate.
- Service invoice receipts and outstanding balance update under row lock.
- Role permission declarations and document sequences.

## Explicitly incomplete
- Return approval controls, return condition/disposition, and financial/cost reconciliation remain incomplete.
- The job-card estimate editor now offers active labour/other catalogue items, prefills description and default unit rate, and retains manual entry. Selected catalogue IDs are stored alongside the copied description/rate on each estimate line; later catalogue changes do not rewrite saved estimate lines. The server rechecks active status and item type when saving.
- Labour time clock, warranty-covered labour, service packages,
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
