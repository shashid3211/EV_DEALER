# P11 coverage and production blockers

## Included
- Operational KPI dashboard for sales orders, bookings, leads, workshop jobs, vehicles
  in stock/reserved and open warranty claims.
- Reports for sales, enquiries, vehicle inventory, procurement, service, parts movements,
  warranty claims and customer feedback.
- Date-range validation capped at 366 days.
- CSV export with UTF-8 BOM for spreadsheet compatibility.
- Permission-protected report routes and starter React pages.

## Important assumptions / blockers
- Query column names and status values are illustrative integration assumptions; reconcile
  every query with the final migrations from P0–P10.
- Some report queries reference likely schema names that may differ (`grand_total`,
  `assigned_technician_id`, `received_at`, `spare_part_stock_movements`, etc.).
- Current `ReportFilterRequest` authorizes view permission; export must additionally
  enforce `reports.operational.export` in the export action before release.
- CSV export currently loads a bounded result set into memory; move to chunked cursor
  streaming for high-volume production data.
- Add location/date/status filters and user-specific row-level visibility where required.
- Inventory ageing needs reliable received/stock-entry dates; current report is a stock
  snapshot, not a fully reconciled ageing calculation.
- Inventory valuation, gross margin and profitability are intentionally excluded until
  a formally approved operational costing policy exists; no accounting ledger is added.
- Sales conversion denominator needs a defined cohort rule; simple lead statuses are not
  a time-cohort conversion metric.
- Add chart datasets, drilldowns, scheduled reports, saved filters and PDF export.
- Add MySQL query-plan/index review, authorization tests, CSV formula-injection escaping,
  pagination tests, browser tests and full regression.
- No tests, migrations, builds or runtime execution were performed.
