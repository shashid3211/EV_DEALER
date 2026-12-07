# EV DMS — P1 and P2 Source Delivery

This additive source pack implements the next backend slice:
- P1: configurable dealership masters, user/role administration endpoints, permission catalogue.
- P2: multi-brand vehicle catalogue CRUD and serialized vehicle registration/listing.

This is source code, not yet a runnable or fully verified application. Merge this pack with
P0 and the official Laravel React starter shell. The full application is still in development.

## Important implementation notes
- Configurable master records are stored in MySQL; no fixed brand/model/variant/colour/location
  lists are embedded in the UI.
- Deletion is restricted where records are referenced; deactivate masters instead.
- Vehicle chassis number is unique; vehicle creation is transactional and creates an initial
  stock movement record.
- Backend policies and FormRequest authorization are enforced.
- UI pages are added in a later integration slice after the backend workflows are complete.
