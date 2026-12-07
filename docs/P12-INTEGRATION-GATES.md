# P12 integration gates

P12 is the consolidation phase. The prior P0–P11 ZIPs are additive source increments and
must not be treated as a verified application. Do not run local installation as the user's
next task until these gates are addressed.

## Gate A — canonical repository and schema
- Establish one canonical Laravel app tree and one Composer/npm lockfile.
- Reconcile every migration in chronological order; detect duplicate table/column creation.
- Select one PK strategy and standardize FK types, money precision, timestamps and enums.
- Reconcile model relations, casts, scopes, factories, policies and route names.
- Confirm all referenced models, tables, columns and services exist.

## Gate B — cross-module transactions
- P4 goods receipt → serialized vehicle records → vehicle stock movement.
- P5 booking/reservation → vehicle allocation → P6 PDI → invoice → delivery.
- P6 delivery → P8 policy selection/activation for exact brand/model/variant and component.
- P7 parts issue/return → P9 stock ledger; no direct aggregate quantity mutation.
- P8 component replacement → P7 job card + P9 controlled serialized-component movement.
- P10 notification outbox → queued provider adapter → attempt log and idempotent delivery.
- P11 reports read canonical data and enforce export permissions.

## Gate C — full-stack screens
Every module must have a complete Inertia React experience:
- index/list with server pagination, search, filters, sorting and column controls
- create/edit forms with Zod + server validation errors
- show/detail page with timeline, linked records and permitted actions
- confirmation dialogs for irreversible operations
- empty, loading, error and unauthorized states
- responsive sidebar/header, breadcrumbs and role-aware navigation
- accessible keyboard/focus states and light/dark theme.

## Gate D — security and correctness
- Backend policy/permission checks on every action.
- Validate related customer/vehicle/job-card ownership and tenant/business context.
- CSRF, mass-assignment review, upload validation/private storage, output escaping.
- Concurrency tests for vehicle reservation, stock balances, payment receipt and serial uniqueness.
- Audit before/after values without leaking secrets or excessive customer PII.
- CSV formula-injection protection and export authorization.

## Gate E — test and release evidence
- Composer install + npm/pnpm install with committed lockfiles.
- All migrations up/down on clean MySQL 8.4.
- Pest unit/feature tests; Playwright core workflow tests.
- TypeScript check, ESLint, production Vite build.
- Full regression across sales, procurement, service, warranty, parts, notifications and reports.
- Backup/restore rehearsal, queue/scheduler checks, error logging and deployment documentation.

## Known release status
This P12 package is a foundation and checklist. No prior P0–P11 package has been merged
or executed in this environment. No production-readiness or test-pass claim is made.
