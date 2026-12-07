# P3 CRM coverage

## Added in this source slice
- Lead capture with sequential lead number.
- Lead list search, status and assignee filtering.
- Lead detail data payload with customer, variant, activity and test-ride history.
- Lead assignment endpoint.
- Lead status update with lost-reason validation and activity timeline entry.
- Activity/follow-up creation and completion.
- Test-ride scheduling with licence and consent validation.
- Test-ride outcome recording and odometer validation.
- Test-ride vehicle row lock and in-stock eligibility check.
- CRM/test-ride migration, permissions, routes and focused feature tests.

## Outstanding before CRM certification
- Customer duplicate detection/merge workflow and customer edit/deactivate.
- CRM React pages and form UX (create/edit/detail/timeline/calendar).
- Follow-up queue, overdue indicators, reminder delivery and notification preferences.
- Test-ride availability conflict prevention for the same vehicle/time slot.
- Test-ride start workflow and vehicle odometer capture controls.
- Assignment scope rules and complete permission matrix.
- Full MySQL integration, race-condition and browser tests.
- Review `DocumentNumberService` prefix/padding handling so each sequence's configured
  prefix and padding are used consistently rather than duplicated in controller calls.
