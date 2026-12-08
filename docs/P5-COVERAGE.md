# P5 Sales — source coverage and remaining work

## Implemented source
- Administrator-managed quotation catalogue items with name/code, reusable description, default unit price, optional default tax rate, active/inactive lifecycle, server validation and audit events.
- Quotation creation loads active configured catalogue items and can apply their description and defaults to the current vehicle quotation line; the saved quotation line retains its own description, unit price and tax snapshot.
- Quotation create/list/detail with itemized pricing.
- Decimal-safe paise calculations and line-level discounts/tax.
- Quotation submit/approve workflow using dedicated discount approval permission.
- Booking creation with customer/quotation validation.
- Vehicle row lock and active reservation check before booking.
- Vehicle state changes to reserved in the booking transaction.
- Booking advance receipt record with payment method and transaction reference.
- Booking allocation with booking, vehicle and reservation row locks.
- Booking cancellation, reservation release and vehicle return to in-stock.
- Refund request record with pending-approval status and amount bounded by advances.
- Sales order conversion with one-sales-order-per-booking database constraint.
- Audit events, route declarations, permission seeder and migration.

## Configurable quotation item catalogue — source increment

- Added an administrator-managed quotation item catalogue with unique code, reusable document description, default unit price, optional tax rate and active/inactive state.
- Added create/update/deactivate actions protected by `settings.manage` and audit events.
- Master Data settings now exposes quotation item administration.
- Active configured items are supplied to the quotation creation page. Selecting one prefills the line description, unit price and configured tax rate; the salesperson can adjust the values for that quotation.
- The quotation line stores its own description, unit price, discount and tax rate. It does not retain a live dependency on the catalogue record, so later catalogue edits do not rewrite the saved quotation.
- Removed the fixed default quotation description and 5% tax value from the quotation form.

**Remaining in this area:** the current quotation form still creates one vehicle-variant line. A full multi-line quotation editor, non-vehicle line support, and reusable item support across proforma invoices/sales invoices are not included in this increment. Runtime migrations, Pest tests, TypeScript typecheck and browser validation have not been executed.

## Not yet certified
- Pricing configuration (ex-showroom, insurance, registration, accessories, subsidy,
  handling, logistics) and effective-dated price lists.
- Per-role/per-user discount ceilings and multi-level approval matrix.
- Quotation revision/versioning, PDF print templates, customer acceptance capture. Configured catalogue selection currently fills the existing vehicle line; independent non-vehicle/add-on lines and multi-line quotation editing remain incomplete.
- Booking payment edit/reversal and refund approval/payment execution.
- Reservation expiry/release scheduler and hold duration settings.
- Customer/vehicle ownership validation and duplicate booking edge-case tests.
- Full GST/tax calculation and invoice compliance validation by a qualified Indian tax
  professional.
- Delivery/PDI and invoice integration (next development increments).
- React/Inertia screens, responsive UX, notifications and browser tests.
- Full integrated MySQL concurrency/security/regression test suite.

The source package is an implementation increment, not a claim of full application
completion or production readiness.
