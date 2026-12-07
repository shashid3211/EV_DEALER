# EV DMS P12 — Full-stack Laravel + Inertia + React + shadcn/ui Integration Foundation

## Locked frontend/backend architecture
- Laravel 13 modular monolith; PHP 8.3+
- MySQL 8.4
- Inertia.js + React 19 + TypeScript
- shadcn/ui (Radix primitives) + Tailwind CSS 4
- Vite; TanStack Table; React Hook Form + Zod; Recharts; Lucide React
- Pest for backend tests; Playwright for browser E2E
- Laravel Sanctum may be enabled later for a mobile/API client; it is not a separate frontend.

The frontend is a Laravel-served Inertia application. React pages are rendered through
Inertia responses and use Laravel routes, controllers, policies, validation, sessions,
CSRF and database models. Do not introduce Next.js, a separate Node backend, Supabase,
or a separately deployed SPA.

This package provides shared frontend foundations, navigation, layouts, report pages,
and a P12 integration gate. It is not a complete integrated application release.
