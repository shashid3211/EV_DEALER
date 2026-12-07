# EV DMS — P0 Foundation

This is the first source-code delivery for the EV Dealership Management System.
It establishes the application conventions, operational domain foundation, authorization,
audit trail, document numbering, and core catalogue/customer/vehicle records.

**Not yet a complete application.** Later deliveries add the full sales, procurement,
workshop, warranty, spare-parts, reporting, and UI workflows. No local installation or
testing is requested at this stage.

## Target stack
- Laravel 13 / PHP 8.3+
- MySQL 8.4 LTS
- React 19 + TypeScript + Inertia
- Tailwind CSS 4 + shadcn/ui
- Spatie Laravel Permission
- Pest

Use the official Laravel React starter kit as the upstream application shell when the
full source set is assembled. These files are organized as an application overlay and
must not replace starter-kit authentication/configuration files.

## Architectural rules
- One dealership / one business; no tenant database architecture.
- Multiple vehicle brands are supported through database-driven catalogue masters.
- Individual vehicles are serialized inventory records. Chassis/VIN is unique.
- Component replacement is historical; never overwrite a vehicle's prior battery/motor.
- Operational payment/invoice records only. No general ledger or accounting module.
- Sensitive actions require server-side permissions and audit events.
- Money is stored as DECIMAL, never floating point.
- Master data is database-driven; do not hard-code brands, models, colours, locations,
  payment methods, or service categories in UI code.

## Integration
Copy the `app/`, `database/`, `routes/`, and `tests/` directories into the Laravel
application root. Merge `routes/web.php` and `bootstrap/app.php` carefully with the
official starter kit. Install compatible versions of the packages listed in
`composer.require.json`; exact versions should be resolved together when the complete
application is assembled.
