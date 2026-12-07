# P10 coverage and integration blockers

## Included source
- Support ticket creation, assignment, message timeline and controlled status transitions.
- Internal notes separated from customer-visible replies by permission.
- Customer communication history across walk-in, phone, email, SMS and WhatsApp.
- Configurable notification templates with safe scalar placeholder substitution.
- Notification delivery log lifecycle: queued, processing, sent and failed.
- Service reminders by due date and/or odometer.
- Customer ratings and tracked feedback follow-up.
- Permissions, audit events, migration, routes and starter notification templates.

## Not yet production complete
- `CustomerNotificationService::deliver` only marks a log as processing. It deliberately
  does not send SMS/WhatsApp/email. Add provider adapters, queued jobs, retry/backoff,
  idempotency, delivery callbacks, opt-out handling and provider credentials in secret storage.
- No scheduler is registered for due reminders. Implement reminder selection, duplicate
  suppression, customer consent and delivery-window rules before enabling automated sends.
- Customer contact preference, consent, DND and unsubscribe management are not implemented.
- Secure attachment upload, private storage, file scanning and customer portal access are absent.
- Customer portal/API authentication and rate limits are absent.
- Add ticket SLA calendars, escalation rules, reopen policy, CSAT/NPS reports and assignment queues.
- Validate customer/vehicle/job-card relationships in requests; current foreign keys only
  ensure each referenced row exists, not that they belong together.
- Ensure internal notes are never exposed through customer-facing APIs or exports.
- Add UI pages, browser tests, queue tests, provider contract tests and P0–P9 regression.
- Confirm role names exist in the integrated role seeder.
- No migrations, tests, builds or runtime execution were performed.
