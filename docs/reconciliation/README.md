# Reconciliation status

This source tree combines the non-conflicting files from P0–P12 under conventional
Laravel paths and selects later phase model variants where clear additive changes existed.
All colliding originals are retained under `source-variants/`. Document sequence definitions
were consolidated into one idempotent seeder. The route entry point includes phase route files.

**This remains an integration/development workspace, not a verified or production-ready Laravel release.**
The repository now includes a Laravel application scaffold (`composer.json`, `composer.lock`,
`artisan`, `bootstrap/`, `config/`), frontend manifests/lockfile, Vite entry points and tests.
However, dependency installation, application boot, MySQL migration execution, Pest tests,
full TypeScript checking, Vite production build and browser workflows have not been certified.

Known reconciliation boundaries:
- P0 creates `vehicle_component_installations`; P8 extends that table with component
  registry and lifecycle fields instead of creating a duplicate table. MySQL up/down behavior
  still requires execution testing.
- P0 and P3 both contribute to `leads` and `lead_activities`; P3 is designed as alterations,
  but rollback must be checked against MySQL index naming and the base schema.
- Model/table columns, foreign key names, enums and relationship assumptions need schema-wide
  runtime reconciliation. A selected model file does not guarantee every queried column exists.
- The source includes Inertia pages for implemented workflows, but page presence does not certify
  workflow completeness or successful runtime integration.
- P12.15/P12.16 reports record static checks only. They explicitly leave Composer/Laravel boot,
  clean MySQL migration and rollback, Pest, frontend build/typecheck and browser validation open.
- The current migration directory contains 21 migrations: the 20 ordered P12.16 migrations plus
  the later additive branch-foundation migration dated 2026-12-07. See
  `P12.16-MIGRATION-ORDER.md` and `P12-INTEGRATION-AUDIT.md`.

Do not treat static PHP lint, manifest parsing, or deterministic filenames as proof that the
application or schema works at runtime.
