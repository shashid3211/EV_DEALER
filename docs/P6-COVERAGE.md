# P6 PDI, invoicing and delivery — source coverage

## Added
- PDI template and checklist item data models.
- PDI creation from an eligible sales order, snapshotting template checklist rows into PDI results.
- Operational PDI register with eligible-order/template selection and inspection history.
- PDI detail checklist UI for pass/fail/not-applicable results, observed values, remarks, corrective actions, save, submit and authorized reopen.
- Mandatory checklist completion and failure gating before PDI pass; optional checklist items may remain pending.
- Reopen passed PDI with authorized reason.
- Sales invoice issuance only after passed PDI, with duplicate invoice protection.
- Invoice operational receipt collection and outstanding balance update under row lock.
- Delivery scheduling only after invoice issuance.
- Delivery completion requires full invoice payment, handover acknowledgements and vehicle hold.
- Vehicle state changes to sold and booking/order to delivered.
- Warranty activation on delivery when an active warranty policy exists.
- Audit records, permissions, route declarations, document sequences and migration.

## Not yet certified / known integration work
- PDI template administration supports creation, immutable successor versions, checklist-item copying, audit events and deactivation. Brand/model applicability is stored and displayed, but automatic operational matching/fallback rules remain open.
- PDI photo/video attachments, battery/charger diagnostic test readings and QC sign-off.
- Re-inspection lifecycle should retain failed-result history rather than overwrite only latest status.
- GST calculation is deliberately not hard-coded: tax split, place-of-supply, HSN/SAC,
  invoice numbering and e-invoice/e-way bill applicability need verified business rules
  and qualified Indian tax review before production issuance.
- Current invoice issue endpoint creates a zero-tax split placeholder from sales-order totals;
  do not use it for statutory invoicing until the tax engine is implemented and approved.
- Invoice PDF/print, credit note/debit note, receipt reversal and refund workflows.
- Delivery document uploads, signature capture/storage validation and accessory checklist.
- Warranty policy matching by brand/model/variant and OEM-specific duration/terms.
- Vehicle battery/motor serial linkage and warranty component coverage integration.
- UI pages, notifications, browser tests, MySQL integration and full regression.
- Reconcile all model relations, enum values, migration names, seeder dependencies and
  route inclusion across P0–P6 before considering the app runnable.
