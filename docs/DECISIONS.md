# Architecture decisions — P0

1. **Single dealership boundary:** one operational business and one database. Multiple
   brands are catalogue records, not separate tenants.
2. **Serialized vehicle stock:** each vehicle has a unique chassis number and its own
   status/location history. A quantity-only vehicle stock table is prohibited.
3. **Component history:** battery, motor and controller installations are append-only
   historical records with removal dates. Replacement must not erase the prior unit.
4. **No accounting subsystem:** no chart of accounts, journals, ledger, reconciliation,
   or financial statements. The product stores operational invoices, receipts, advances,
   supplier payment status and outstanding summaries in their respective workflows.
5. **Operational masters:** brands, models, variants, colours, stock locations, payment
   methods, service categories and other configurable values are maintained in MySQL.
6. **Authorization:** every sensitive endpoint must enforce a permission or policy on
   the server. Hiding a button is not authorization.
7. **Auditability:** record actor, event, subject, timestamp, request IP and before/after
   values for material changes. Secrets and credentials must be redacted.
8. **Concurrency:** reservations, stock movements, document numbers and payment
   allocations must use database transactions and row locks where needed.
9. **Money:** use DECIMAL columns and decimal-safe calculations.
10. **Indian dealership context:** GST fields and Indian address conventions are
    supported; tax rates and invoice rules remain configurable and require professional
    validation before production use.
