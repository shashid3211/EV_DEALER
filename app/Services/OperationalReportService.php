<?php
namespace App\Services;

use App\Models\PartStockCount;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OperationalReportService
{
    private function boundedRange(array $filters): array
    {
        $from = $filters['from'];
        $to = $filters['to'];
        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages(['to' => 'Report date range cannot exceed 366 days.']);
        }
        return [$from, $to];
    }

    private function dateFilter(Builder $query, string $column, array $filters): Builder
    {
        [$from, $to] = $this->boundedRange($filters);
        return $query->whereBetween($column, [$from, $to]);
    }

    private function dateOnlyFilter(Builder $query, string $column, array $filters): Builder
    {
        [$from, $to] = $this->boundedRange($filters);
        return $query->whereBetween($column, [$from->toDateString(), $to->toDateString()]);
    }

    public function dashboard(array $filters): array
    {
        [$from, $to] = $this->boundedRange($filters);
        $sales = DB::table('sales_orders')->whereBetween('order_date', [$from->toDateString(), $to->toDateString()]);
        $bookings = DB::table('bookings')->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()]);
        $leads = DB::table('leads')->whereBetween('created_at', [$from, $to]);
        $jobs = DB::table('service_job_cards')->whereBetween('received_at', [$from, $to]);
        $converted = (clone $leads)->whereIn('status', ['converted', 'won'])->count();
        $leadCount = (clone $leads)->count();

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'sales_trend' => DB::table('sales_invoices')->selectRaw("DATE_FORMAT(invoice_date, '%Y-%m') as period, COUNT(*) as orders, SUM(grand_total) as value")
                ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
                ->whereNotIn('status', ['cancelled', 'void'])->groupBy('period')->orderBy('period')->get()->map(fn ($r) => (array) $r)->all(),
            'sales' => [
                'orders' => (clone $sales)->whereNotIn('status', ['cancelled', 'draft'])->count(),
                'sales_order_value' => (string) ((clone $sales)->whereNotIn('status', ['cancelled', 'draft'])->sum('grand_total') ?? 0),
                'tax_value' => (string) ((clone $sales)->whereNotIn('status', ['cancelled', 'draft'])->sum('tax_total') ?? 0),
                'invoice_value' => (string) DB::table('sales_invoices')->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])->whereNotIn('status', ['cancelled', 'void'])->sum('grand_total'),
                'invoice_received' => (string) DB::table('sales_invoices')->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])->whereNotIn('status', ['cancelled', 'void'])->sum('amount_received'),
                'invoice_balance_due' => (string) DB::table('sales_invoices')->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])->whereNotIn('status', ['cancelled', 'void'])->sum('balance_due'),
            ],
            'bookings' => [
                'count' => (clone $bookings)->whereNotIn('status', ['cancelled'])->count(),
                'advance_received' => (string) ((clone $bookings)->whereNotIn('status', ['cancelled'])->sum('advance_received') ?? 0),
                'balance_due' => (string) ((clone $bookings)->whereNotIn('status', ['cancelled'])->sum('balance_due') ?? 0),
            ],
            'enquiries' => ['count' => $leadCount, 'converted' => $converted, 'conversion_rate' => $leadCount ? round(($converted / $leadCount) * 100, 1) : 0],
            'service' => [
                'jobs_opened' => (clone $jobs)->count(),
                'jobs_closed' => (clone $jobs)->whereIn('status', ['closed', 'delivered'])->count(),
                'jobs_pending' => DB::table('service_job_cards')->whereNotIn('status', ['closed', 'delivered', 'cancelled'])->count(),
            ],
            'inventory' => [
                'vehicles_in_stock' => DB::table('vehicles')->whereIn('status', ['in_stock', 'available'])->count(),
                'vehicles_reserved' => DB::table('vehicles')->whereIn('status', ['reserved', 'allocated'])->count(),
                'total_registered' => DB::table('vehicles')->count(),
            ],
            'warranty' => ['claims_open' => DB::table('warranty_claims')->whereNotIn('status', ['settled', 'rejected', 'closed'])->count()],
            'procurement' => ['orders' => DB::table('purchase_orders')->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])->count(), 'value' => (string) DB::table('purchase_orders')->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])->whereNotIn('status', ['cancelled'])->sum('grand_total')],
        ];
    }

    public function sales(array $filters): array
    {
        $query = DB::table('sales_orders as so')
            ->leftJoin('bookings as b', 'b.id', '=', 'so.booking_id')
            ->leftJoin('customers as c', 'c.id', '=', 'so.customer_id')
            ->leftJoin('users as u', 'u.id', '=', 'so.created_by')
            ->leftJoin('vehicles as v', 'v.id', '=', 'so.vehicle_id')
            ->leftJoin('vehicle_variants as vv', 'vv.id', '=', 'v.vehicle_variant_id')
            ->leftJoin('vehicle_models as vm', 'vm.id', '=', 'vv.vehicle_model_id')
            ->leftJoin('brands as br', 'br.id', '=', 'vm.brand_id')
            ->select(['so.id', 'so.sales_order_number', 'so.order_date', 'so.status', 'so.subtotal', 'so.discount_total', 'so.tax_total', 'so.grand_total', 'c.first_name', 'c.last_name', 'c.business_name', 'u.name as sales_executive', 'br.name as brand_name', 'vm.name as model_name']);
        $this->dateOnlyFilter($query, 'so.order_date', $filters);
        if (!empty($filters['status'])) $query->where('so.status', $filters['status']);
        if (!empty($filters['brand_id'])) $query->where('br.id', $filters['brand_id']);
        return $query->orderByDesc('so.order_date')->limit(5000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function invoices(array $filters): array
    {
        $query = DB::table('sales_invoices as si')->leftJoin('customers as c', 'c.id', '=', 'si.customer_id')
            ->leftJoin('sales_orders as so', 'so.id', '=', 'si.sales_order_id')
            ->select(['si.id', 'si.invoice_number', 'si.invoice_date', 'si.status', 'si.subtotal', 'si.discount_total', 'si.taxable_total', 'si.cgst_total', 'si.sgst_total', 'si.igst_total', 'si.cess_total', 'si.grand_total', 'si.amount_received', 'si.balance_due', 'si.customer_gstin', 'so.sales_order_number', 'c.first_name', 'c.last_name', 'c.business_name']);
        $this->dateOnlyFilter($query, 'si.invoice_date', $filters);
        if (!empty($filters['status'])) $query->where('si.status', $filters['status']);
        return $query->orderByDesc('si.invoice_date')->limit(5000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function receipts(array $filters): array
    {
        $query = DB::table('sales_invoice_receipts as r')->join('sales_invoices as si', 'si.id', '=', 'r.sales_invoice_id')
            ->leftJoin('payment_methods as pm', 'pm.id', '=', 'r.payment_method_id')
            ->leftJoin('users as u', 'u.id', '=', 'r.recorded_by')
            ->select(['r.id', 'r.receipt_number', 'r.payment_date', 'r.amount', 'r.status', 'r.transaction_reference', 'si.invoice_number', 'pm.name as payment_method', 'u.name as recorded_by']);
        $this->dateOnlyFilter($query, 'r.payment_date', $filters);
        if (!empty($filters['status'])) $query->where('r.status', $filters['status']);
        return $query->orderByDesc('r.payment_date')->limit(5000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function brandModels(array $filters): array
    {
        $query = DB::table('sales_orders as so')->join('vehicles as v', 'v.id', '=', 'so.vehicle_id')
            ->join('vehicle_variants as vv', 'vv.id', '=', 'v.vehicle_variant_id')
            ->join('vehicle_models as vm', 'vm.id', '=', 'vv.vehicle_model_id')
            ->join('brands as br', 'br.id', '=', 'vm.brand_id')
            ->select('br.name as brand_name', 'vm.name as model_name', DB::raw('COUNT(so.id) as units_sold'), DB::raw('SUM(so.grand_total) as sales_value'))
            ->whereNotIn('so.status', ['cancelled', 'draft']);
        $this->dateOnlyFilter($query, 'so.order_date', $filters);
        return $query->groupBy('br.id', 'br.name', 'vm.id', 'vm.name')->orderByDesc('units_sold')->get()->map(fn ($r) => (array) $r)->all();
    }

    public function enquiries(array $filters): array
    {
        $query = DB::table('leads as l')->leftJoin('users as u', 'u.id', '=', 'l.assigned_to')
            ->leftJoin('customers as c', 'c.id', '=', 'l.customer_id')
            ->select(['l.id', 'l.lead_number', 'l.created_at', 'l.status', 'l.source', 'l.expected_purchase_date', 'u.name as assigned_executive', 'c.first_name', 'c.last_name', 'c.business_name', 'c.phone']);
        $this->dateFilter($query, 'l.created_at', $filters);
        if (!empty($filters['status'])) $query->where('l.status', $filters['status']);
        return $query->orderByDesc('l.created_at')->limit(5000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function inventory(array $filters): array
    {
        $query = DB::table('vehicles as v')->join('vehicle_variants as vv', 'vv.id', '=', 'v.vehicle_variant_id')
            ->join('vehicle_models as vm', 'vm.id', '=', 'vv.vehicle_model_id')->join('brands as br', 'br.id', '=', 'vm.brand_id')
            ->leftJoin('customers as c', 'c.id', '=', 'v.current_customer_id')
            ->select(['v.id', 'v.vin', 'v.chassis_number', 'v.motor_serial_number', 'v.status', 'v.purchase_date', 'v.purchase_cost', 'br.name as brand_name', 'vm.name as model_name', 'vv.name as variant_name', 'c.first_name as owner_first_name', 'c.last_name as owner_last_name']);
        if (!empty($filters['brand_id'])) $query->where('br.id', $filters['brand_id']);
        if (!empty($filters['status'])) $query->where('v.status', $filters['status']);
        return $query->orderBy('br.name')->orderBy('vm.name')->limit(10000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function procurement(array $filters): array
    {
        $query = DB::table('purchase_orders as po')->leftJoin('suppliers as s', 's.id', '=', 'po.supplier_id')
            ->select(['po.id', 'po.po_number', 'po.order_date', 'po.expected_date', 'po.status', 'po.subtotal', 'po.tax_total', 'po.grand_total', 's.name as supplier_name']);
        $this->dateOnlyFilter($query, 'po.order_date', $filters);
        if (!empty($filters['status'])) $query->where('po.status', $filters['status']);
        return $query->orderByDesc('po.order_date')->limit(5000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function service(array $filters): array
    {
        $query = DB::table('service_job_cards as j')->leftJoin('customers as c', 'c.id', '=', 'j.customer_id')
            ->leftJoin('vehicles as v', 'v.id', '=', 'j.vehicle_id')->leftJoin('users as u', 'u.id', '=', 'j.technician_id')
            ->select(['j.id', 'j.job_card_number', 'j.status', 'j.received_at', 'j.repair_started_at', 'j.repair_completed_at', 'j.closed_at', 'j.odometer_km', 'j.qc_status', 'c.first_name', 'c.last_name', 'c.business_name', 'v.vin', 'u.name as technician_name']);
        $this->dateFilter($query, 'j.received_at', $filters);
        if (!empty($filters['status'])) $query->where('j.status', $filters['status']);
        return $query->orderByDesc('j.received_at')->limit(5000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function parts(array $filters): array
    {
        $query = DB::table('part_stock_movements as m')->join('spare_parts as p', 'p.id', '=', 'm.spare_part_id')
            ->leftJoin('part_locations as l', 'l.id', '=', 'm.part_location_id')
            ->select(['m.id', 'm.movement_type', 'm.quantity_delta', 'm.reference_type', 'm.reference_id', 'm.occurred_at', 'p.sku', 'p.name as part_name', 'l.name as location_name']);
        $this->dateFilter($query, 'm.occurred_at', $filters);
        if (!empty($filters['status'])) $query->where('m.movement_type', $filters['status']);
        return $query->orderByDesc('m.created_at')->limit(10000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function partStock(array $filters): array
    {
        $query = DB::table('part_stock_balances as b')->join('spare_parts as p', 'p.id', '=', 'b.spare_part_id')
            ->join('part_locations as l', 'l.id', '=', 'b.part_location_id')
            ->select(['p.sku', 'p.name as part_name', 'l.name as location_name', 'b.quantity_on_hand', 'b.quantity_reserved', DB::raw('(b.quantity_on_hand - b.quantity_reserved) as quantity_available')]);
        return $query->orderBy('p.name')->orderBy('l.name')->limit(10000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function stockCounts(array $filters): array
    {
        $postedAdjustments = DB::table('part_stock_movements')
            ->select([
                'reference_id', 'spare_part_id', 'part_location_id', 'part_bin_id',
                DB::raw('SUM(quantity_delta) as posted_adjustment_quantity'),
            ])
            ->where('reference_type', PartStockCount::class)
            ->where('movement_type', 'stocktake_adjustment')
            ->groupBy('reference_id', 'spare_part_id', 'part_location_id', 'part_bin_id');

        $query = DB::table('part_stock_count_lines as cl')
            ->join('part_stock_counts as c', 'c.id', '=', 'cl.part_stock_count_id')
            ->join('spare_parts as p', 'p.id', '=', 'cl.spare_part_id')
            ->join('part_locations as l', 'l.id', '=', 'c.part_location_id')
            ->leftJoin('part_bins as b', 'b.id', '=', 'cl.part_bin_id')
            ->leftJoin('users as opened_by', 'opened_by.id', '=', 'c.counted_by')
            ->leftJoin('users as approved_by', 'approved_by.id', '=', 'c.approved_by')
            ->leftJoinSub($postedAdjustments, 'pa', function ($join) {
                $join->on('pa.reference_id', '=', 'c.id')
                    ->on('pa.spare_part_id', '=', 'cl.spare_part_id')
                    ->on('pa.part_location_id', '=', 'c.part_location_id')
                    ->whereRaw('pa.part_bin_id <=> cl.part_bin_id');
            })
            ->select([
                'c.count_number', 'c.status', 'l.name as location_name',
                'p.sku', 'p.name as part_name', 'b.code as bin_code',
                'cl.system_quantity', 'cl.counted_quantity', 'cl.variance_quantity',
                DB::raw('COALESCE(pa.posted_adjustment_quantity, 0) as posted_adjustment_quantity'),
                'c.created_at as count_opened_at', 'c.counted_at', 'c.approved_at',
                'opened_by.name as opened_by', 'approved_by.name as approved_by',
                'cl.notes as line_notes',
            ]);

        $this->dateFilter($query, 'c.created_at', $filters);
        if (!empty($filters['status'])) $query->where('c.status', $filters['status']);

        return $query->orderByDesc('c.created_at')->orderBy('c.count_number')
            ->orderBy('p.name')->limit(10000)->get()->map(fn ($row) => (array) $row)->all();
    }

    public function warranty(array $filters): array
    {
        $query = DB::table('warranty_claims as wc')->leftJoin('customers as c', 'c.id', '=', 'wc.customer_id')
            ->leftJoin('vehicles as v', 'v.id', '=', 'wc.vehicle_id')->leftJoin('vehicle_components as vc', 'vc.id', '=', 'wc.vehicle_component_id')
            ->select(['wc.id', 'wc.claim_number', 'wc.status', 'wc.claim_type', 'wc.failure_date', 'wc.requested_amount', 'wc.approved_amount', 'wc.oem_reference', 'wc.submitted_at', 'wc.decision_at', 'c.first_name', 'c.last_name', 'c.business_name', 'v.vin', 'vc.component_type']);
        $this->dateOnlyFilter($query, 'wc.failure_date', $filters);
        if (!empty($filters['status'])) $query->where('wc.status', $filters['status']);
        return $query->orderByDesc('wc.failure_date')->limit(5000)->get()->map(fn ($r) => (array) $r)->all();
    }

    public function feedback(array $filters): array
    {
        $query = DB::table('customer_feedback as f')->leftJoin('customers as c', 'c.id', '=', 'f.customer_id')
            ->select(['f.id', 'f.rating', 'f.category', 'f.follow_up_required', 'f.follow_up_status', 'f.created_at', 'c.first_name', 'c.last_name', 'c.business_name']);
        $this->dateFilter($query, 'f.created_at', $filters);
        return $query->orderByDesc('f.created_at')->limit(5000)->get()->map(fn ($r) => (array) $r)->all();
    }
}
