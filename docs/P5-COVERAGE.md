# P5 Sales — source coverage and remaining work

## Implemented source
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

## Not yet certified
- Pricing configuration (ex-showroom, insurance, registration, accessories, subsidy,
  handling, logistics) and effective-dated price lists.
- Per-role/per-user discount ceilings and multi-level approval matrix.
- Quotation revision/versioning, PDF print templates, customer acceptance capture.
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
