# P1–P2 coverage and remaining work

## Implemented in this source slice
- Operational master models: service categories, payment methods, suppliers.
- Master-data listing/create/update/deactivate endpoints and dedicated Inertia management UI for stock locations, colours, service categories and payment methods.
- Unique-code validation and audit events for master-data create/update/deactivate; stock locations with active vehicle stock cannot be deactivated.
- Brand, model and variant creation with per-parent code uniqueness.
- Catalogue tree listing and safe deactivation rules.
- Serialized vehicle registration with initial stock movement in one transaction.
- Vehicle register UI with search/status filters, pagination, registration form and active catalogue/master selection.
- Vehicle detail UI with serialized identity, customer/location context and stock movement history.
- Transactional vehicle stock transfer for in-stock units, with row locking, active destination validation, movement history, audit event and permission enforcement.
- Supplier and purchase-order base schema/models for the next procurement slice.
- Permission checks at request/controller level and audit events on material creates.

## Still required before P1/P2 can be certified complete
- Complete edit/update forms and validation for every operational master and vehicle catalogue record (master-data CRUD and catalogue CRUD source is now present; runtime verification remains open).
- Additional dependency checks for master deactivation beyond the active-vehicle stock-location guard.
- User/role/permission management UI and endpoints.
- Complete React/Inertia pages, navigation, filters, forms, empty/error states and responsive layout across the remaining P1/P2 workflows.
- Variant and model deactivation endpoints and full audit coverage.
- Vehicle edit, quarantine, reservation and status-transition service. Transfer is implemented for in-stock units; remaining vehicle workflows and full MySQL verification remain open.
- Automated integration tests against MySQL and complete authorization matrix.
- Merge route file into the final route registry and resolve exact package compatibility.

This is deliberately explicit: source coverage is not equivalent to module certification.


## Vehicle stock transfer increment

- Implemented an authorized transfer endpoint guarded by `vehicles.move`.
- Transfer service locks the vehicle row, permits only `in_stock` vehicles, validates an active destination, rejects the current location, updates the vehicle location and appends a `stock_transfer` movement with actor, timestamp and reason.
- Controller wraps the transfer and audit record in an outer database transaction so the audit and movement commit or roll back together.
- Vehicle detail page exposes the transfer form only to users with the move permission and for in-stock vehicles.
- Feature coverage added for successful transfer, reserved vehicle rejection, same/inactive destination rejection and missing permission. Runtime execution remains pending.
