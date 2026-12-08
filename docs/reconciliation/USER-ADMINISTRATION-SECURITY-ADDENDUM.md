# User Administration Security Addendum

**Status:** Source hardening committed; runtime verification pending  
**Scope:** Owner-role privilege elevation through user administration.

## Finding

The user-administration controller validated that a requested role existed and that the actor had `users.manage`, but it did not distinguish the highly privileged `Owner` role from ordinary operational roles. A custom account granted `users.manage` could therefore attempt to create or promote another account as Owner.

## Remediation

- Only an actor who already has the `Owner` role may assign the `Owner` role.
- The restriction is enforced server-side for both user creation and user updates.
- Existing protections remain: Owner accounts cannot be demoted or deactivated through this screen.
- The check runs before any database transaction mutates the user or role.

## Regression coverage added

- Non-owner user administrator cannot create an Owner account.
- Non-owner user administrator cannot promote an existing account to Owner.
- Existing Owner can grant the Owner role.

These tests are authored but not executed. Composer dependencies and a runnable Laravel application are not available in this workspace. This is a focused source-level remediation, not a complete authorization certification.
