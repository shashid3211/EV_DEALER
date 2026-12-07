# EV DMS — P4 Procurement & Vehicle Inventory

Additive Laravel backend source for supplier records, purchase orders, purchase approval,
goods receipt, per-unit chassis/motor serial capture, serialized vehicle stock posting,
vehicle transfer and controlled inventory adjustment.

This package is not a complete or certified application. It must be merged with P0–P3
and the official Laravel React starter shell. React/Inertia screens, end-to-end tests and
full application integration remain outstanding.

## Business controls
- Purchase order totals are calculated server-side from item values.
- PO approval is a distinct permission-controlled action.
- Goods receipt is allowed only against an approved/partially received PO.
- Received quantity cannot exceed ordered quantity.
- Each received EV is created as an individual vehicle record with a unique chassis number.
- Receipt, vehicle creation and initial stock movement happen in one DB transaction.
- Transfers lock the vehicle row and write a movement history record.
- Inventory adjustments require a reason and permission; they do not silently delete history.
- Supplier payments are operational payment/status records, not a general ledger.
