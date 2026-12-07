# Reconciliation status

This source tree combines the non-conflicting files from P0–P12 under conventional
Laravel paths and selects later phase model variants where clear additive changes existed.
All colliding originals are retained under `source-variants/`. Document sequence definitions
were consolidated into one idempotent seeder. The route entry point includes phase route files.

**This is not a verified or runnable Laravel release.** In particular:
- P0 creates `vehicle_component_installations`; P8 now extends that table with component
  registry and lifecycle fields instead of creating a duplicate table. The migration has
  been statically linted, but its MySQL up/down behavior still requires execution testing.
- P0 and P3 both create `leads` and `lead_activities` in migration 0001 vs migration 0003's
  table/index alterations. The migration 0003 is designed as alterations, but its rollback
  must be checked against MySQL index naming and base schema.
- Model/table columns, foreign key names, enums and relationship assumptions need schema-wide
  reconciliation. A chosen model file does not guarantee its columns exist.
- P1–P12 contain backend source but not complete Inertia pages for every module.
- package metadata is partial (`composer.require.json` and `package.json`); no composer.json,
  lockfiles, complete Vite/Tailwind config, auth scaffolding or full Laravel bootstrap is supplied.
- No tests, migrations, typecheck, lint, Vite build or runtime verification has been executed.
