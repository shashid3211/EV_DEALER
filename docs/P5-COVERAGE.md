# P5 Sales — source coverage and remaining work

## Implemented source
- Administrator-managed quotation catalogue items with name/code, reusable description, default unit price, optional default tax rate, active/inactive lifecycle, server validation and audit events.
- Administrator-managed invoice catalogue items with the same reusable description and default-value structure, independent table/model, settings UI, permission-protected CRUD/deactivation, and audit events. Feature-test source covers create/update/deactivate and denied access.
- Invoice catalogue records are currently administration-only. The existing invoice issuance path still creates its current vehicle line and does not consume catalogue items; invoice-line pricing/tax treatment and transaction snapshot integration remain open pending approved business rules.
- Quotation creation loads active configured catalogue items and can apply their description and defaults to any quotation line; the saved quotation line retains its own description, unit price and tax snapshot.
- Quotation lines now support an optional vehicle variant, allowing standalone accessory/charge lines as well as vehicle-linked lines.
- The quotation editor supports multiple lines, adding/removing lines, per-line catalogue selection, description, quantity, unit price, discount and tax rate.
- Store validation accepts up to 50 lines, quantities up to 999, and nullable vehicle variants; decimal-safe pricing remains centralized in `SalesPricingService`.
- A schema migration makes `quotation_items.vehicle_variant_id` nullable while retaining its foreign-key integrity. Rollback refuses to discard non-vehicle line data.
- Added feature-test source for creating multiple standalone lines and asserting persisted line snapshots and totals, plus a pricing unit test for standalone-line calculations.
- Quotation create/list/detail with itemized pricing.
- Decimal-safe paise calculations and line-level discounts/tax.
- Quotation submit/approve workflow using dedicated discount approval permission.
- Booking creation with customer/quotation validation. Booking form now lists approved, unexpired quotations for the selected customer; the linked quotation and its line snapshot are visible on booking detail. The quotation is explicitly a reference: booking price, discount, tax and advance remain separately entered and sales-order conversion continues to use the booking totals only.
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

**Remaining in this area:** quotation catalogue items currently prefill line snapshots; there is no live catalogue dependency or line-to-catalogue foreign key. Quotation catalogue items are not reused by invoice issuance. The separate invoice catalogue currently has administration only; invoice issuance does not yet consume its records or snapshot their values. Runtime migrations, Pest tests, TypeScript typecheck and browser validation have not been executed.

## Not yet certified
- Pricing configuration (ex-showroom, insurance, registration, accessories, subsidy,
  handling, logistics) and effective-dated price lists.
- Per-role/per-user discount ceilings and multi-level approval matrix.
- Quotation revision/versioning, PDF print templates and customer acceptance capture.
- Booking payment edit/reversal and refund approval/payment execution.
- Reservation expiry/release scheduler and hold duration settings.
- Customer/vehicle ownership validation and duplicate booking edge-case tests. Quotation-to-booking commercial total reconciliation remains intentionally unresolved; quotation add-ons are not automatically carried into booking, sales order or invoice totals.
- Full GST/tax calculation and invoice compliance validation by a qualified Indian tax
  professional.
- Delivery/PDI and invoice integration (next development increments).
- React/Inertia screens, responsive UX, notifications and browser tests.
- Full integrated MySQL concurrency/security/regression test suite.

The source package is an implementation increment, not a claim of full application
completion or production readiness.
