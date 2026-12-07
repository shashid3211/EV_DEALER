# P9 coverage and integration blockers

## Included
- Database-driven stock locations and bins.
- Part-to-brand/model/variant compatibility mapping.
- Location/bin stock balances and immutable stock movement records.
- Stock adjustments with row locks and negative/reserved stock guard.
- Reservations for workshop job cards and reservation release.
- Inter-location transfer request, dispatch and receipt with line-level quantities.
- Physical stock count snapshots, variance capture and approval posting.
- Supplier return posting as an outbound stock movement.
- Permissions, document sequences, routes and migration.

## Critical integration work
- Reconcile `SparePart.available_quantity` and P4/P7 inventory model. P9 updates legacy
  aggregate for compatibility; after migration, location/bin balances must become the
  single source of truth. Do not retain two independent stock balances.
- P7 `ServicePartConsumptionController` must be refactored to consume a reservation or
  call this ledger service. Do not run the P7 direct decrement and P9 ledger together.
- Transfer dispatch currently handles only unbinned source balances; support bin selection
  and destination bins in the transfer UI/API before using bin-managed warehouses.
- Transfer receipt must account for partial receipt, damage, short receipt and transit loss
  with separate discrepancy approval; current implementation records received quantity only.
- Supplier return endpoint currently posts a stock movement but does not create a persisted
  supplier-return header/lines or link to original goods receipt/PO. Complete this before
  production supplier return workflows.
- Add expiry/release scheduler for stale reservations and a controlled issue-to-job-card
  transaction that decrements on-hand and reserved balances atomically.
- Add purchase receipt posting integration, barcode/QR label printing, reorder rules,
  minimum/maximum stock, multi-UOM conversion, batch/lot tracking and serialised parts.
- MySQL nullable composite unique semantics, balance row creation races and all stock
  concurrency paths need database-specific tests and a safe upsert/locking strategy.
- Add frontend pages, filters, CSV exports, alerts, tests and P0–P8 regression.
- No migrations, tests, build or runtime execution were performed in this package.
