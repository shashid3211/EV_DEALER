# EV Dealer Management System — Business Requirements

**Repository:** `shashid3211/EV_DEALER`  
**Status:** Business requirements baseline captured from dealership-provided instructions and reference images  
**Scope authority:** This document records the user's requirements and supplied business references. It does not authorize additional business rules or modules.

## 1. Core requirements

### BR-01 — Dynamic application
The application must be dynamic. Dealership-specific catalogue values, form options, document line items, checklist items and similar configurable content must not be hard-coded into application screens or business logic where an administrator is expected to maintain them.

### BR-02 — Admin-managed configuration (CRUD)
Provide administration CRUD for configurable data, including at minimum the categories explicitly identified by the user:
- Vehicle and product catalogues.
- Fixed-content dropdown options used by catalogue and operational forms.
- Quotation line items.
- Invoice line items.
- Service-estimation checklist items.
- Other comparable configurable master data used by the application.

The administrator must be able to define and maintain these values. Relevant forms and documents must consume the configured values. The exact fields, validation, dependencies and activation/deactivation rules must follow the existing business records and be confirmed where the references do not specify them.

### BR-03 — Attractive, elegant UI
The UI must be more attractive and elegant than the current basic resource-list presentation. Screens should be coherent, readable and professional, with usable forms and operational workflows. The supplied printed documents and promotional catalogues are visual/business references, not a mandate to copy their promotional artwork into the application UI.

### BR-04 — Document generation in the application's own format
The application must generate dealership documents using a consistent, professionally designed application format, based on the supplied examples. Document data must come from saved application records and configured catalogue/master data.

### BR-05 — WhatsApp sharing
Generated documents must be shareable with customers through WhatsApp in the application's designed format. The document should be generated first (normally as a PDF) and then shared. Record/document ownership and customer association must be preserved. The exact WhatsApp provider/API and delivery tracking requirements are not specified in the supplied requirements and must not be invented.

## 2. Supplied product catalogue references

The supplied promotional images show these product names and visible advertised values. These are reference content only; do not treat them as authoritative live prices or warranty policy without administrator confirmation.

### 2.1 Commercial / cargo vehicles
- E-DOOT: loading capacity 400 kg; range 70/130 km; battery warranty 3 years; charging time 5–6 hours; motor & controller 12 months; battery voltage 60V/72V; battery capacities 30Ah/40Ah/45Ah/60Ah; storage size 32 × 32 inches.
- E-FORCE: loading capacity 500 kg; range 70/130 km; battery warranty 3 years; charging time 5–6 hours; motor & controller 12 months; battery voltage 60V/72V; battery capacities 30Ah/40Ah/45Ah/60Ah; storage size 32 × 42 inches.
- VIRAJ Bronze/Silver: loading capacity 500 kg; range 70/130 km; battery warranty 3 years; charging time 5–6 hours; motor & controller 12 months; battery voltage 60V/72V; battery capacities 30Ah/40Ah/45Ah/60Ah; storage size 32 × 42 inches.
- PRITHVI LX-SD-DD: loading capacity 350 kg; range 70/130 km; battery warranty 3 years; charging time 5–6 hours; motor & controller 12 months; battery voltage 60V/72V; battery capacities 30Ah/40Ah/45Ah.
- SPORTS 3 WHEEL: range 60–100+ km; battery warranty 1/3 years; charging time 5–6 hours; motor & controller 12 months. Other specification cells are not filled in the reference.

### 2.2 Two-wheelers
- SHARVIL: advertised price ₹95,999; range 110+ km; battery warranty 3 years; charging time 4–5 hours; motor & controller 12 months.
- SHARVIL+: advertised price ₹1,45,999; range 228+ km; battery warranty 3+2 years; charging time 5–6 hours; motor & controller 12 months.
- E Nine: advertised price ₹85,000; range 100+ km; battery warranty 3 years; charging time 5–6 hours; motor & controller 12 months.
- E Nine+: advertised price ₹1,09,000; range 150+ km; battery warranty 3 years; charging time 5–6 hours; motor & controller 12 months.
- AURRA: advertised price ₹76,000; range 60+ km; battery warranty 1 year; charging time 7–8 hours; motor & controller 12 months.
- AURRA PRO: advertised price ₹1,15,000; range 140+ km; battery warranty 3 years; charging time 5–6 hours; motor & controller 12 months.
- MINI Lead Acid: advertised price ₹49,999; range 60 km; battery warranty 1 year; charging time 7–8 hours; motor & controller 12 months.
- MINI Lithium Ion: advertised price ₹65,999; range 100 km; battery warranty 3 years; charging time 4–5 hours; motor & controller 12 months.
- SPORT Single Light LFP Smart BMS: advertised price ₹73,999; range 100 km; battery warranty 3 years; charging time 4–5 hours; motor & controller 12 months.
- SPORT Double Light LFP Smart BMS: advertised price ₹75,999; range 100 km; battery warranty 3 years; charging time 4–5 hours; motor & controller 12 months.

The promotional material also lists Smart BMS benefits: charging percentage, mobile connectivity, battery life, over-charging protection, state of charge, health checkup, over-discharging protection, short-circuit protection, temperature controller, fault detection and range cut-off. Treat these as configurable catalogue/specification content, not as a promise that every model supports every feature.

Several battery-capacity cells and other fields are blank in the supplied images. Preserve them as unspecified rather than filling them with assumptions.

## 3. Supplied document/workflow references

The images show examples of the dealership's existing paper documents. The application must support the corresponding digital document workflows.

### DOC-01 — Quotation
Visible structure:
- Quotation number and date.
- Customer / recipient.
- Line table: serial number, particulars, quantity, rate and amount.
- Dealership identity and signature areas.

### DOC-02 — Proforma invoice
Visible structure:
- Document number and date.
- Customer name, address and mobile.
- Model name.
- Vehicle ex-showroom price (the sample labels it inclusive of 5% GST).
- Road tax.
- RTO registration fees.
- Optional insurance.
- Accessories.
- On-road price / total.
- Dealership bank details and terms/conditions.

The sample contains specific tax wording and terms. They must be treated as sample content, not automatically generalized to every transaction.

### DOC-03 — Advance receipt
Visible structure:
- Receipt number, date and dealership identity.
- Bill-to party: name, address, phone, GSTIN/UIN, state and code.
- Product details: model, colour, battery capacity, battery warranty, battery type and accessories.
- HSN code, quantity and amount columns.
- Discount, total amount, advance and balance.
- Cash/online and delivery-date details.
- Terms and customer signature.

### DOC-04 — Sales invoice
Visible structure:
- Invoice number, issue date and delivery date.
- Bill-to party details, GSTIN/UIN, state and code.
- Model, colour, chassis number, battery number, battery capacity, battery type, motor number/capacity.
- Battery, motor, controller and charger warranty details.
- HSN, quantity and amount.
- CGST, SGST, IGST, total and amount in words.
- Terms and customer signature.

Tax rates, tax applicability and statutory compliance must be configurable/validated; do not infer legal treatment from the sample alone.

### DOC-05 — Repair estimate
Visible structure:
- Estimate number and date.
- Customer, vehicle model, colour, mobile, kilometre reading, service number and technician.
- Parts/job details and amounts.
- Part cost, labour charges and total.
- Terms explaining that the estimate may change and is not the final invoice.

### DOC-06 — Battery health check-up report
Visible structure:
- Report number and date.
- Customer, vehicle model, colour, mobile and kilometre reading.
- Battery number and battery type.
- Visual/physical inspection: battery body condition, connection/wiring and charging socket.
- Technical parameters: total battery voltage, full charging time, battery temperature and charger output voltage.
- Cell load/capacity test: initial voltage, load-test voltage, voltage drop and estimated battery range.
- Battery health status.
- Next service number/date, technician, check-up charges, handling charge and total.

The reference is a paper form. It does not define diagnostic thresholds, formulas or automatic battery-health grading. Those must be specified before implementing automated conclusions.

## 4. Existing dealership identity shown in references

The promotional and paper references identify the dealership as **Masanabai E-Scooters** and show locations/contact details in Belgaum/Belagavi. The application should support configurable dealership branding and contact information for generated documents. Do not hard-code a particular branch address or phone number into document templates.

## 5. Implementation acceptance criteria

A requirement is not complete merely because a database table or generic listing exists.

- Admin can create, view, edit and deactivate applicable configurable records.
- Validation and uniqueness rules are enforced on the server.
- Operational forms load their options/items from active configured records.
- Existing saved transactions retain their historical descriptions, rates and values if a catalogue item is later edited or deactivated.
- Document totals are calculated server-side using decimal-safe arithmetic.
- Generated document output is printable and shareable in the application's own visual format.
- WhatsApp sharing is available from the relevant saved document/customer workflow.
- Permission checks protect configuration, document generation and sharing.
- UI includes useful create/edit states, validation feedback, empty states and clear success/error feedback.

## 6. Explicit boundaries and unresolved details

- Do not hard-code catalogue values or promotional prices as permanent business rules.
- Do not invent missing battery capacities, tax rates, warranty conditions, diagnostic formulas, approval rules or WhatsApp provider behaviour.
- Do not replace the supplied document structures with generic invoices/estimates that omit their business fields.
- Do not assume every document field is editable by every user; role permissions need confirmation from the existing authorization requirements.
- Keep the already approved application architecture unless the user explicitly changes it.
- This requirements baseline does not authorize CI/CD, staging, deployment or production changes.

## 7. Traceability

This document was created from the user's explicit requirements message and the attached dealership promotional/product images and paper-document samples. Where a reference image leaves a field blank or does not specify a rule, the requirement remains unspecified pending user/admin configuration.
