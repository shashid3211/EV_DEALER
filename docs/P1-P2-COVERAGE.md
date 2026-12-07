# P1–P2 coverage and remaining work

## Implemented in this source slice
- Operational master models: service categories, payment methods, suppliers.
- Master-data listing/create/deactivate endpoints for stock locations, colours,
  service categories and payment methods.
- Brand, model and variant creation with per-parent code uniqueness.
- Catalogue tree listing and safe deactivation rules.
- Serialized vehicle registration with initial stock movement in one transaction.
- Vehicle listing/search/status filtering.
- Supplier and purchase-order base schema/models for the next procurement slice.
- Permission checks at request/controller level and audit events on material creates.

## Still required before P1/P2 can be certified complete
- Edit/update forms and validation for every master and catalogue record.
- Master-specific dependency checks before deactivation.
- User/role/permission management UI and endpoints.
- React/Inertia pages, navigation, filters, forms, empty/error states and responsive layout.
- Variant and model deactivation endpoints and full audit coverage.
- Vehicle edit, detail, transfer, quarantine, reservation and status-transition service.
- Automated integration tests against MySQL and complete authorization matrix.
- Merge route file into the final route registry and resolve exact package compatibility.

This is deliberately explicit: source coverage is not equivalent to module certification.
