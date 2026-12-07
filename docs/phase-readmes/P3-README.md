# EV DMS — P3 CRM Source

Additive Laravel source slice for CRM: lead capture, assignment, status updates,
follow-up scheduling/completion, activity timeline and test-ride scheduling/outcomes.

This is not the complete CRM or full application. It is intended to merge with the
previous P0 and P1–P2 source packs and the official Laravel React starter shell.
The React/Inertia CRM pages and end-to-end certification are still outstanding.

## Rules
- A lead belongs to a customer and can be assigned to a user.
- Follow-ups are stored as activities, not ephemeral UI reminders.
- Status transitions are validated and recorded in the lead activity timeline.
- Test rides store vehicle, customer, assigned staff, scheduled time, consent and outcome.
- The backend checks permissions; UI visibility alone is never authorization.
