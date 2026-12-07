# P4 Procurement & Inventory — coverage

## Implemented source
- Supplier list, create, update and guarded deactivation.
- Purchase order creation with server-side subtotal/tax/grand-total calculations.
- Draft/approved/partially received/received/cancelled PO lifecycle endpoints.
- Approval and cancellation permissions.
- Goods receipt posting against approved POs.
- Ordered-vs-received quantity validation under row locks.
- Individual vehicle creation from received unit serial details.
- Chassis/VIN uniqueness validation and database constraints.
- Initial stock movement records for every received vehicle.
- Vehicle stock list with location/status/brand filters.
- Vehicle transfer with row locking and movement history.
- Controlled inventory status adjustment with reason and audit record.
- Operational supplier payment record schema; no ledger/accounting tables.

## Not yet complete / certification blockers
- Supplier payment create/update/reversal workflow and outstanding calculation.
- Purchase return to supplier and debit/credit note operational records.
- Purchase order edit workflow while draft.
- Partial receipt UX for line-by-line serial entry and scanning.
- Duplicate serial checks across all component serial types, not just chassis/VIN.
- Vehicle detail page and complete movement timeline.
- Reservation/allocation locks and availability-aware sales integration.
- Transfer approvals and stock-count reconciliation workflow.
- UI pages, navigation, dashboards and responsive forms.
- Automated integration/race-condition tests on MySQL and browser tests.
- Full package/route/migration merge validation across P0–P4.
