# EV DMS — P5 Sales Source

This additive source pack implements core dealership sales operations:
- customer quotations with itemized price components and server-side totals;
- configurable discount approval workflow;
- booking creation with an optional advance receipt;
- per-vehicle reservation and allocation under database row locks;
- booking cancellation with a controlled operational refund record;
- sales order conversion from an accepted booking.

This is not the complete application and has not been integration-tested against a running
Laravel/MySQL installation. Merge with the preceding P0–P4 source packs and official
Laravel React starter shell. UI pages and full end-to-end certification remain outstanding.

No general ledger, chart of accounts, journals, bank reconciliation or financial statements
are introduced. Payment/refund rows are operational records linked to bookings.
