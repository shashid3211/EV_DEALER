# Architecture lock — EV DMS

## Request lifecycle
Browser → Laravel web route → middleware/authentication/authorization → Laravel controller
→ application service/domain workflow → MySQL transaction → Inertia response → React page.
Form submission follows the reverse path using Inertia router/form helpers. Server-side
validation and authorization are authoritative; client validation is usability only.

## Frontend rules
1. All authenticated operational screens are Inertia React pages under `resources/js/pages`.
2. Use shadcn/ui components from `resources/js/components/ui` and shared app components.
3. Use TypeScript; no untyped business payloads or `any` for domain data.
4. Use Laravel named routes. Prefer Ziggy's `route()` helper if installed; otherwise use
   explicit server-provided URLs. Do not hardcode endpoint strings throughout pages.
5. TanStack Table for operational data grids: sorting, filtering, pagination, column visibility.
6. React Hook Form + Zod for complex forms; server validation errors must be displayed.
7. Recharts for dashboards only when chart data is supplied by the backend.
8. Lucide icons, Sonner toast notifications, responsive layouts and accessible controls.
9. No direct database access from React. No business rules enforced only in React.
10. No separate REST API requirement for the web UI. Keep controller actions Inertia-first.

## Full-stack boundaries
- Laravel owns identity, permissions, workflow, pricing, tax calculations, stock ledger,
  document numbering, audit logs, notifications and report aggregation.
- React owns presentation, client-side interaction and pre-validation.
- Inertia transports page props and form submissions.
- MySQL is authoritative. Use DB transactions, row locks and unique constraints for
  reservation, serial-number, stock and payment invariants.
- Mobile API can be added later through Sanctum and reuse the same application services.

## Module delivery definition
A module is not complete when only a migration/controller or only a screen exists.
Completion requires: schema + models/relations + domain services + validation + policies +
audit + routes + Inertia list/detail/create/edit pages + empty/loading/error states +
filters/pagination + tests + navigation + integration with adjacent workflows.
