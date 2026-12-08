# Branch Foundation & Staff Assignment Addendum

**Status:** Source implementation committed; runtime verification pending  
**Architecture boundary:** One dealership and one operational database, as required by `docs/DECISIONS.md`.

## Delivered

- Branch master records with unique codes, type, contact/GST/address fields and active status.
- User-to-branch many-to-many membership and an optional user default-branch reference.
- Branch administration page and server-side `branches.manage` route protection.
- Staff assignment from branch administration, including a branch-level primary-staff flag.
- User administration now displays branch memberships and supports assigning multiple active branches and selecting one default branch during create/edit.
- User create/update, role changes, membership synchronization and audit records are wrapped in database transactions.
- Default branch must be one of the submitted active branch memberships.
- Existing branch-level `is_primary` pivot flags are preserved when user memberships are edited.

## Explicit non-goal

Branch membership is currently administrative metadata. It does **not** enforce branch-level filtering or isolation for vehicles, sales, procurement, service, parts inventory, reports or other operational records. The single-dealership decision remains in force; no tenant model or branch-specific operational data partitioning is introduced by this increment.

Any future branch-level operational visibility or stock ownership policy requires an explicit product decision and corresponding schema/workflow design before implementation.

## Tests added

- Branch foundation and relationship tests.
- Branch management permission, create/update, duplicate code, staff assignment and activation tests.
- User branch assignment, default-branch validation, inactive-branch rejection and Owner-role privilege tests.

All added tests remain unexecuted. Do not treat this source work as runtime-certified or production-ready.
