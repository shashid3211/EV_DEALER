# EV DMS — Consolidated Source Workspace (source increments through December 2026)

Target stack: PHP 8.4.1+ + Laravel 13 + MySQL 8.4 + Inertia.js + React 19 + TypeScript + Tailwind CSS 4.

This workspace consolidates the available P0–P12 phase sources and subsequent reconciliation increments. It is an integration/development workspace, **not a ready-to-install or production-certified application**. Review `docs/reconciliation/README.md` and the phase-specific reports before execution.

No local installation is requested at this stage. Composer dependencies are not installed; Laravel boot, MySQL migrations, Pest tests, frontend dependency installation, full TypeScript typecheck, Vite production build and browser tests remain outstanding.

## Latest increments

- **P12.3:** Catalogue master/schema reconciliation and initial stock-ledger workflow corrections. See `docs/reconciliation/P12.3-SCHEMA-WORKFLOW-FIXES.md`.
- **P12.4–P12.6:** Frontend shell, CRM and sales workflow interfaces. See the corresponding P12.4/P12.5 reports.
- **P12.8:** Parts inventory operations UI and ledger consistency corrections. See `docs/reconciliation/P12.8-PARTS-INVENTORY-OPERATIONS.md`.
- **P12.9:** Spare-part procurement, goods receipts, supplier returns, bin-aware transfers and reservation consumption. See `docs/reconciliation/P12.9-INVENTORY-BACKEND-INTEGRITY.md`.
- **P12.10:** Service appointments, reception, job-card diagnosis/estimates/repair/QC, parts issue, invoicing, receipts and paid handover/close. Also fixes vehicle delivery status/customer ownership and service vehicle lifecycle integrity. See `docs/reconciliation/P12.10-SERVICE-WORKSHOP-FRONTEND.md`.

Each increment is source development only until integrated runtime, database and browser validation have passed.

## P12.11 — Warranty & EV component lifecycle

This increment adds warranty-policy administration, variant-aware delivery warranty activation, warranty claim evidence handling, component registration/install/remove interfaces, battery diagnostic capture, and vehicle component lifecycle history.

### Implemented in source
- Warranty policies can be created, edited and activated/deactivated with brand/model/variant scope, coverage durations, kilometre limits, effective dates, terms and exclusions.
- Delivery resolves the most specific active policy applicable to the delivered vehicle's actual brand, model and variant on the delivery date. If no policy matches, the delivery transaction fails instead of selecting the first active policy or silently delivering without warranty activation.
- Warranty preliminary eligibility checks date windows and policy kilometre limits. Exclusions are surfaced for mandatory human/OEM review; they are not auto-interpreted as an automatic rejection.
- Claim creation verifies the job card belongs to the warranty vehicle/customer and verifies a selected component was installed in that vehicle on the failure date. Claim odometer is persisted by an additive migration.
- Warranty evidence uploads use the `local` private disk and authorized downloads; supported file types are validated. Malware scanning is not included and must be configured before production use.
- Component installation validates role/type, availability, vehicle-brand compatibility and job-card/vehicle association. Battery diagnostics require a battery currently installed in the selected vehicle and validate cell-voltage and temperature ranges.
- Component pages provide registration, installation, removal, diagnostic capture and lifecycle history interfaces.

### Validation boundary
PHP syntax lint and TypeScript/TSX transpile syntax checks are recorded in `P12.11-VALIDATION.json`. These are static checks only. The full Laravel application, MySQL migration sequence, Pest suite, full TypeScript typecheck, Vite production build, authorization integration, file-storage permissions and browser workflows have not been executed in this workspace. Do not treat P12.11 as production-certified.

### Packaging note
This reconciled workspace contains the modular application source and dependency manifests, but it is not yet a complete Laravel installation scaffold (`composer.json`, full Laravel bootstrap/configuration, installed vendor dependencies and frontend node_modules are not present). The P12 source archive is for continued integration/development, not direct deployment.


## P12.12 — Customer Support & Customer Experience UI
- Added operational support-ticket register and detail workflow.
- Added customer communication timeline/capture.
- Added service-reminder create/filter/complete workflows.
- Added customer feedback capture and follow-up review.
- Added customer ownership checks for linked vehicles and support tickets.
- Static validation: 209 PHP files linted, 0 PHP syntax errors; 47 TSX files syntax-checked, 0 syntax diagnostics.
- Full runtime/database/browser verification remains pending. See `docs/reconciliation/P12.12-IMPLEMENTATION-REPORT.md`.


## P12.13 — Notification Delivery Engine
- Added consent-aware notification queueing and provider adapter contract.
- Added Laravel Mail email delivery and configurable HTTP adapters for SMS/WhatsApp.
- Added idempotency, bounded retries, stale-worker recovery and delivery logs.
- Added notification template, customer consent preference, manual send and delivery-log pages.
- Integrated support-ticket acknowledgement/status notifications and scheduled date-based service reminders.
- Corrected vehicle ownership validation to use `vehicles.current_customer_id` and repaired role-seeder dependencies.
- Static validation: 227 PHP files linted, 0 syntax errors; 51 TSX files syntax-checked, 0 syntax diagnostics.
- Laravel boot, MySQL migrations, Pest, full typecheck/build and provider sandbox/live tests remain pending. See `docs/reconciliation/P12.13-IMPLEMENTATION-REPORT.md`.


## Application completion roadmap

- Current module coverage, remaining work, integration blockers and release gates are tracked in `docs/EV-DMS-APPLICATION-COMPLETION-ROADMAP.md`.
- P12 integration audit: `docs/reconciliation/P12-INTEGRATION-AUDIT.md`.
- The immediate next slice is Inertia v3 adapter alignment and reproducible dependency/build validation. The application remains unverified for runtime and production use.

## Administration addenda — Branch foundation and user security

- Branch master administration and user-to-branch membership management are implemented. Users can be assigned to multiple active branches and have one default branch. See `docs/reconciliation/BRANCH-FOUNDATION-STAFF-ASSIGNMENT.md`.
- Branch membership is administrative metadata only. The approved single-dealership/single-database architecture remains unchanged; branch-level operational record or inventory isolation is not implemented.
- Owner-role grants are restricted to existing Owner accounts for both user creation and role updates. See `docs/reconciliation/USER-ADMINISTRATION-SECURITY-ADDENDUM.md`.
- Feature tests have been added for these changes but have not been executed. Runtime, database, full typecheck/build and browser verification remain release gates.
