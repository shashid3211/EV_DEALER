# BR-01 — Configurable dealership master-data audit

**Branch:** `dev/p12-integration-ci`  
**Audit status:** Source review completed; no runtime verification performed.

## Purpose

Identify dealership-maintained reference values that should be administered as master data, distinguish them from application workflow states, and record operational coverage without introducing new business rules.

## Existing configurable records confirmed in source

| Master data | Administration | Operational use confirmed | Assessment |
|---|---|---|---|
| Vehicle colours | Master Data settings CRUD; active/inactive lifecycle | Vehicle register and vehicle detail forms load active colours | Configurable and connected |
| Stock locations | Master Data settings CRUD; active/inactive lifecycle | Vehicle registration and transfer forms load active locations | Configurable and connected; deactivation blocks locations with active vehicle stock |
| Payment methods | Master Data settings CRUD; `requires_reference` setting | Booking advances, booking refunds, sales-invoice receipts and service-invoice receipts validate active methods; receipt forms load active methods | Configurable and connected across reviewed payment flows |
| Service appointment sources | Master Data settings CRUD; active/inactive lifecycle | Appointment form loads active sources and submits source code | Configurable and connected |
| Service categories | Master Data settings CRUD; default labour rate | No category field or relationship exists in appointment, job-card, estimate or invoice workflows; estimate labour pricing is supplied by the separate service-estimate catalogue | Administration-only legacy master; no operational integration is authorized by the current requirements |
| Quotation catalogue items | Master Data settings CRUD; active/inactive lifecycle | Quotation editor loads reusable descriptions and price/tax defaults | Configurable and connected |
| Invoice catalogue items | Master Data settings CRUD; active/inactive lifecycle | No invoice issuance consumption is implemented; catalogue remains administration-only | Configurable, operational integration pending approved invoice rules |
| Service estimate catalogue items | Master Data settings CRUD; active/inactive lifecycle | Workshop estimate editor loads active labour/other items and prefills description/rate | Configurable and connected; spare parts remain in P9 |\n| PDI templates and checklist items | Dedicated settings controller, routes, administration screen, audit events and immutable successor-version workflow | PDI start consumes active templates; version creation copies checklist items into a new template row and deactivates the previous version, leaving historical PDI references intact | Configurable and versioned at source level; automatic brand/model applicability resolution remains open |

All settings CRUD paths inspected require `settings.manage`; writes record audit events. Deactivation is used for catalogue/source records rather than deleting historical references.

## Values that should remain application-controlled

These are not dealership catalogue data and should not be made editable through generic master-data settings:

- Vehicle, booking, quotation, procurement, workshop, warranty and invoice workflow statuses.
- Role names, permission keys and authorization policy.
- Service estimate item types (`labour`, `part`, `other`) and the boundary that spare parts are managed by P9 inventory.
- Diagnostic severity values and QC decisions.
- System-generated document-number prefixes and numbering sequence identifiers.
- Validation rules, lifecycle transitions and stock movement types.

Changing these values can invalidate state transitions, authorization, reporting, stock integrity or external document references. Any future change requires a separately defined business requirement and migration plan.

## Findings and gaps

1. **Service categories:** CRUD exists, including a default labour rate, but no category field/relationship or consumer exists in the inspected appointment, job-card, estimate and invoice workflows. The dealership requirements do not call for service-category selection. The current estimate workflow uses the separate service-estimate catalogue for labour/other line descriptions and rates. Treat service categories as an unused legacy master: retain existing records and CRUD for now, do not add operational selectors or apply its default rate, and do not delete/deprecate it without an explicit owner decision.
2. **Invoice catalogue:** Admin maintenance exists, but invoice issuance does not consume these records. Do not connect it until invoice line composition, tax treatment and snapshot requirements are approved.
3. **Payment method references:** The master supports a `requires_reference` flag and the booking form presents payment methods. Booking advance capture, booking refunds, sales-invoice receipts and service-invoice receipts validate that the selected payment method is active and conditionally require the reference field when `requires_reference=true`. Booking advance, booking refund, sales-invoice and service-invoice forms reflect the requirement in the UI. Both invoice detail pages display recorded receipts and provide permission-aware receipt entry.
4. **Other hard-coded UI lists:** Status filters and workflow decision choices are intentionally fixed application vocabulary in the reviewed pages, not evidence of missing configurable master data.
5. **PDI templates/checklists:** `pdi_templates` and `pdi_template_items` have models and schema fields for name, brand/model applicability, version, active state, section, inspection point, instructions, mandatory flag and order. `VehiclePdiController::store()` requires an active template and creates result rows from its items. However, PDI template administration now supports creating a template, creating a successor version from the active version, copying checklist items, and deactivating a template. Existing template rows and checklist items are not edited or deleted during version creation, so historical PDI result references remain attached to their original item rows. Brand/model fields are stored and displayed, but the operational rule for selecting the most specific applicable template is still unspecified; PDI start remains a manual active-template selection. This is a confirmed configurable checklist administration gap under BR-01/BR-02 and is also listed in P6 coverage. Do not add a naive in-place editor: `vehicle_pdi_results.pdi_template_item_id` references template items, so editing/deleting items can change or break the meaning of historical inspections. The safe implementation needs immutable template versions (or an explicit checklist snapshot strategy), version creation/activation rules, and brand/model fallback behaviour. Those lifecycle rules are not specified by the current business requirements and must be settled before implementing template administration.\n6. **Completeness boundary:** This is a focused source audit of the current master-data administration and representative consumers, not a claim that every form across every phase has been exhaustively inspected.

## Recommended next increments

1. Retain the service-category master as administration-only until the owner confirms whether it should be retired or assigned a defined operational purpose.
2. Leave invoice catalogue disconnected pending approved invoice-line and tax requirements.
3. PDI template administration and immutable successor versions are source-implemented. Before adding automatic template selection, define the brand/model matching and fallback rules explicitly.\n4. Continue a form-by-form audit only where a dealership-maintained value is evidenced; do not convert workflow enums into editable settings.

## Verification

Source files reviewed include `MasterDataController`, the Master Data settings page, vehicle register, booking creation, service appointment creation, and the relevant model/controller consumers. GitHub source inspection only; migrations, PHP tests, TypeScript checks and browser tests were not run.
