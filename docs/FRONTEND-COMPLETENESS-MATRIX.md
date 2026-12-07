# Frontend completeness matrix

This matrix defines required UI coverage. A checked foundation does not mean every module
screen is finished; it records the intended shared standard.

| Capability | Standard |
|---|---|
| Application shell | Laravel-served Inertia React layout |
| Navigation | Role/permission-aware grouped sidebar |
| UI primitives | shadcn/ui + Radix |
| Forms | React Hook Form + Zod + Laravel validation errors |
| Data grids | TanStack Table, server pagination and filters |
| Dashboard charts | Recharts using backend aggregates |
| Notifications | Sonner with Laravel flash messages |
| Icons | Lucide React |
| Styling | Tailwind CSS 4, responsive light/dark |
| Routing | Laravel named routes, Ziggy where installed |
| Authentication | Laravel session auth and CSRF |
| Authorization | Laravel policies/permissions; UI visibility is supplemental |

## Pages included in this increment
- Support ticket list presentation.
- Service reminder list presentation.
- Customer feedback list presentation.
- Shared application layout, navigation, page header and status badge.

## Pages still required
For every business module: create, edit, detail/show, list, timeline, action confirmation,
loading/empty/error states, and permission-specific controls. All prior backend endpoints
must be paired with working Inertia pages before the application is declared complete.
