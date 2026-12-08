# EV Dealer — Application Completion Roadmap

**Repository:** `shashid3211/EV_DEALER`  
**Working branch:** `dev/p12-integration-ci`  
**Assessment basis:** source tree and phase/reconciliation documents inspected at commit `d60951aaddfd96838110777a1d62ac023571e4e7`.  
**Overall status:** broad functional source coverage exists; integrated runtime and production readiness are **not certified**.

## 1. Current project position

The repository contains a consolidated Laravel 13 + MySQL 8.4 + Inertia React + TypeScript application source tree, including:
- Laravel entry points, configuration, Composer manifest and lockfile.
- React/Inertia entry point, Vite/TypeScript configuration, npm manifest and lockfile.
- 21 database migrations, seeders, models, controllers, services and route files.
- Feature/unit test source files.
- P0–P12 coverage and reconciliation documentation.
- Branch administration and staff membership source, with branch membership explicitly limited to administrative metadata.

This is meaningful implementation progress, but the repository is still an integration/development workspace. The presence of manifests and tests does not prove that dependencies install, the application boots, migrations run or workflows work.

## 2. Module-by-module status

| Area | Source coverage | Remaining work before certification |
|---|---|---|
| P0 Foundation / Identity | User/auth tables, login/logout, password reset, initial Owner provisioning, audit foundation | Clean install, password broker/mail, session revocation, seed repeatability, route and policy runtime tests |
| P1–P2 Masters / Vehicles | Operational master CRUD UI/API, vehicle catalogue CRUD, vehicle register/search/filter, registration form and vehicle detail with movement history and transactional in-stock transfer | Vehicle edit/reservation/status workflows, remaining master dependency checks, full UI coverage and MySQL authorization tests |
| P3 CRM / Test rides | Lead/activity and test-ride source, routes and pages | Full workflow regression, relationship validation, complete page states and browser tests |
| P4 Procurement / Inventory | Suppliers, purchase orders, goods receipts, serialized vehicle intake, vehicle stock movement | Supplier payment/reversal and returns, draft PO editing, partial receipt UX, stock count, transfer approvals and race tests |
| P5 Sales | Quotations, approval, booking, reservation, advances, cancellation and refund request source; admin-managed reusable quotation item catalogue with description, default price and optional tax default | Price lists and discount matrix, quotation revision/acceptance/PDF, quotation-to-booking total reconciliation (linked quote is reference-only for now), refund execution, reservation expiry, payment reversal, tax validation |
| P6 PDI / Invoice / Delivery | PDI register/start workflow and interactive checklist/result screens, invoice/receipt, delivery and warranty activation source | PDI template administration, immutable successor-version source implementation and brand/model applicability filtering plus server-side enforcement are implemented; evidence capture and QC; statutory GST/tax engine; compliant invoice documents; credit/debit notes; receipt/refund reversal; correct warranty policy matching |
| P7 Workshop | Appointments, job cards, diagnosis, estimates, repair, QC, service invoice and receipt | Replace temporary direct stock decrement with P9 ledger/reservation service; labour catalogue/time, customer approval evidence, EV diagnostics, tax/returns and decimal-safe calculations |
| P8 Warranty / Components | Policies, component registry/history, diagnostics and claims source | Enforce current-component uniqueness under MySQL concurrency, policy exclusions/km/service checks, secure evidence storage/scanning, OEM integration and atomic replacement workflow |
| P9 Spare-parts Inventory | Locations/bins, compatibility, balances, movements, reservations, transfers and stock counts | Make ledger the single stock truth; remove legacy aggregate divergence; complete bin-aware/partial transfers, supplier return linkage, reservation expiry/issue transaction and concurrency tests |
| P10 Customer Support / Notifications | Tickets, communication, reminders, feedback, templates, queue/delivery source, Meta WhatsApp Cloud API template-text and private PDF media/document-header transport, plus generic SMS adapter | Verify actual provider sending, consent/DND/unsubscribe, scheduler, retries/status callbacks, branded PDF generation/workflow wiring, status callbacks, secure attachments, relationship validation and customer portal/rate limits |
| P11 Reports | KPI dashboard, operational reports and CSV export source | Reconcile query columns/statuses, enforce export permission, formula-injection protection, chunked exports, query plans, report filters/drilldowns and tests |
| P12 Consolidation / Administration | App scaffold, RBAC, IDOR remediations, branch administration, user branch assignment and security hardening | Dependency alignment/install, Laravel boot, migration/runtime validation, full authorization and cross-module regression, frontend/browser checks and CI |

**Important:** A module row marked as source-covered is not certified complete. The phase coverage documents themselves list further gaps.

## 3. Critical integration blockers — do these before adding more modules

### A. Dependency and application boot
- Backend currently constrains `inertiajs/inertia-laravel` to v3.
- Frontend currently constrains `@inertiajs/react` to v2.
- Inertia v3 has a React v3 adapter. Align the frontend adapter and backend adapter on compatible major versions, regenerate the npm lockfile and verify actual imports/behaviour.
- Install Composer and npm dependencies from the committed lockfiles in a reproducible environment.
- Run Laravel package discovery, `artisan about`, `route:list`, and confirm middleware/provider registration.
- Check all frontend imports and Vite alias/component paths.

### B. Database and seed certification
- Run all 21 migrations against a clean MySQL 8.4 database.
- Run all migrations down and back up; inspect foreign keys, unique indexes, nullable composite keys and column alterations.
- Run seeders twice to prove idempotency and verify Owner provisioning is safe.
- Compare every model/controller/service/report query with the resulting schema.
- Test stock, reservation, serial-number, document-number and payment concurrency using real MySQL transactions.

### C. Cross-module business integrity
1. Goods receipt → serialized vehicle → vehicle stock movement.
2. Quotation → booking → reservation → PDI → invoice → payment → delivery.
3. Delivery → exact brand/model/variant warranty policy and component coverage.
4. Workshop part reservation/issue/return → one canonical P9 stock ledger.
5. Component replacement → old component removal + new component installation + job-card evidence in one controlled workflow.
6. Notification outbox → queue worker → provider → retries/idempotency → delivery log.
7. Reports/export → canonical data, authorization and privacy controls.

P7 parts issue and full issue reversal now call the P9 inventory service and persist stock movement/location/bin traceability. Partial returns and reconciliation remain open. The P9 ledger must remain the single source of truth; no parallel aggregate mutation is permitted.

### D. Frontend completion
- Complete every operational list/detail/create/edit workflow required by the product.
- Server pagination, filtering, sorting and column visibility.
- Validation feedback, empty/loading/error/unauthorized states.
- Confirmations for irreversible actions and accessible responsive UI.
- Ensure every navigation link resolves to a real authorized route/page.
- TypeScript typecheck and production Vite build.

### E. Security and release evidence
- Run Pest unit/feature tests and add missing cross-module/concurrency tests.
- Browser E2E tests for critical dealership journeys.
- Review file upload/download, secrets, audit PII, CSV formula injection, rate limits and authorization.
- Add CI for Composer, PHP lint/tests, npm install, TypeScript and Vite build.
- Verify queue worker, scheduler, logs, health checks, backups and restore.
- Prepare environment-specific deployment and rollback documentation.
- Perform UAT with dealership staff before production launch.

## 4. Business rules that require explicit validation

These should not be guessed in code:
- GST treatment, tax splits, HSN/SAC, place of supply, invoice numbering, e-invoice/e-way bill applicability.
- OEM warranty terms, exclusions, service intervals, component coverage and diagnostic thresholds.
- Dealer pricing, discount ceilings, approval levels, refund and payment reversal policies.
- Stock valuation/costing policy, if later required. The current approved boundary excludes a general accounting subsystem.

## 5. Architecture decisions that remain locked

- Single dealership and one operational database.
- Branch membership is administrative metadata only; it does not create branch-level operational data or inventory isolation.
- No chart of accounts, journals, general ledger, bank reconciliation or financial statements.
- MySQL remains authoritative for operational workflows; server-side validation and authorization are mandatory.
- No production deployment or data migration is authorized by this roadmap.

## 6. Completion gates and order

| Gate | Required outcome | Status |
|---|---|---|
| G1 — Dependency alignment | Compatible Inertia adapters; reproducible Composer/npm install | Open |
| G2 — App boot | Laravel boots; routes, middleware, package discovery work | Open |
| G3 — Database | Clean MySQL migrations, rollback, seed repeatability | Open |
| G4 — Domain integration | Sales, stock, workshop, warranty, notifications and reporting work end-to-end | Open |
| G5 — Functional UI | Required pages and critical user journeys complete | In progress / not certified |
| G6 — Automated verification | Pest, TypeScript, Vite, browser and concurrency suites pass | Open |
| G7 — Security / operations | Security review, backup/restore, queue/scheduler and deployment rehearsal | Open |
| G8 — UAT / release | Dealership acceptance and controlled production release | Not started |

## 7. Immediate business-requirements development sequence

Business-requirement completion takes priority over starting unrelated modules. Implement and verify one user-facing capability at a time, preserving existing workflows:

1. **BR-02.1 — Quotation catalogue items:** administrator CRUD for reusable quotation descriptions and default prices/tax values; consume active items in quotation creation; retain transaction snapshots. Source increment now includes admin CRUD, active-item selection, multi-line quotation editing, optional vehicle variants for standalone lines, and transaction snapshots. Runtime migration, Pest, TypeScript and browser verification remain open.
2. **BR-02.2 — Invoice catalogue items:** administrator CRUD, active/inactive lifecycle, server validation, audit events and settings UI are implemented. Invoice issuance does not yet consume catalogue records; invoice-line selection, pricing/tax treatment and immutable invoice snapshots remain open pending approved business rules.
3. **BR-02.3 — Service estimate catalogue:** administrator CRUD, active/inactive lifecycle, validation, audit events and settings UI are implemented for reusable labour and other estimate lines. Spare parts remain in the P9 parts catalogue. The workshop estimate editor now offers active labour/other catalogue selections, prefills description and default unit rate, and preserves copied line values with the catalogue source ID. Manual entry remains supported; the server rejects inactive or mismatched catalogue selections. Runtime verification remains open.
4. **BR-01 — Dynamic catalogue and operational form options:** first increment completed for service appointment sources. Phone, walk-in, website and WhatsApp are seeded as configurable master records; settings CRUD, audit events, active-only appointment form options and server-side active-code validation are implemented. Payment-method reference requirements are enforced in server validation and reflected in booking advance, booking refund, sales-invoice receipt and service-invoice receipt forms. The focused audit traced service categories and found no specified operational consumer or relationship in the current requirements/workshop schema; the existing master remains administration-only pending an owner decision. Workflow statuses, vehicle states, tax rules and security permissions remain application-controlled.
5. **BR-01/BR-02 — PDI checklist configuration:** PDI template administration now creates templates and immutable successor versions with copied checklist items and audit events; the PDI register/start and checklist/result detail workflows are implemented. Brand/model applicability resolution and evidence/diagnostic capture remain open. Before implementing CRUD, define immutable template versioning and brand/model applicability resolution because inspection result rows reference template-item records and must retain historical meaning.
6. **BR-04 — Application-designed documents:** implement the supplied quotation, proforma invoice, advance receipt, sales invoice, repair estimate and battery health report structures with printable/PDF output.
7. **BR-05 — WhatsApp document sharing:** Meta WhatsApp Cloud API is the selected provider. Approved template text and private PDF media upload/document-header message transport are implemented in source; branded PDF generation/workflow wiring, status webhooks and live credential verification remain open.
8. **BR-03 — UI refinement:** bring all administration and operational screens to the agreed consistent, polished visual standard.

Do not infer tax, warranty, battery-diagnostic, provider or approval rules where the requirements leave them unspecified. Do not undertake CI/CD, deployment, staging or production work as part of these increments.
