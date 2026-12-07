export type ReportPeriod = { from: string; to: string };

export type DashboardSummary = {
  period: ReportPeriod;
  sales: { orders: number; invoiced_value: string };
  bookings: { count: number; advance_received: string };
  enquiries: { count: number; converted: number };
  service: { jobs_opened: number; jobs_closed: number; jobs_pending: number };
  inventory: { vehicles_in_stock: number; vehicles_reserved: number };
  warranty: { claims_open: number };
};

export type ReportFilters = {
  from?: string;
  to?: string;
  brand_id?: number;
  status?: string;
};
