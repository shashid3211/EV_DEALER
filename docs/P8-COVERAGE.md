# P8 — coverage and critical constraints

## Included source
- Warranty policy model with vehicle/battery/motor terms and limits.
- Serialized component registry with unique serial numbers.
- Component installation/removal history, odometer readings and service-job linkage.
- Transactional component installation/removal service with row locks and role/type checks.
- Battery diagnostics: SOH, SOC, cycle count, pack/cell voltage, temperature and BMS fault codes.
- Warranty eligibility date-window check by component type.
- Warranty claim draft, submission, OEM decision and settlement event history.
- Permission seeder, document sequence seeder, migration and routes.

## Critical limitations before production
- Eligibility check is preliminary only. It does not enforce kilometres, exclusions,
  service interval compliance, tampering, OEM policy clauses or claim-specific evidence.
  OEM must confirm final eligibility.
- Existing P6 warranty activation must be revised to choose the correct policy for the
  delivered brand/model/variant; current P6 first-active-policy selection is not adequate.
- Component installation must use the dealership's approved parts receipt/stock ledger.
  This package does not implement component procurement or warehouse accounting.
- The `is_current` index is not a database-enforced unique constraint for one current
  component per vehicle/role. Enforce this using supported MySQL locking/constraint strategy
  during integration and add concurrency tests.
- Claim documents table exists, but secure upload validation, private storage, malware scan,
  signed URLs and retention policy are not implemented.
- OEM API integration, claim export formats, credit/settlement reconciliation and replacement
  authorization are not implemented.
- Component replacement flow should atomically remove old component, install new component,
  update job card and create claim evidence; this package exposes lifecycle primitives only.
- Battery diagnostics need OEM-specific BMS adapters and calibrated test equipment validation.
- No React screens, browser tests, MySQL migrations/tests or full P0–P7 regression executed.
- Reconcile foreign keys/table names, model namespaces, enum values, role names and route
  inclusion before integration. No production readiness is claimed.
