<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseOrderRequest;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\VehicleVariant;
use App\Models\StockLocation;
use App\Models\Colour;
use App\Models\SparePart;
use App\Models\PartLocation;
use App\Models\PartBin;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\PurchaseOrderTotals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('procurement.view'), 403);

        $filters = $request->validate([
            'status' => ['nullable', 'in:draft,approved,partially_received,received,cancelled'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $orders = PurchaseOrder::query()->with('supplier')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when(trim($filters['search'] ?? '') !== '', function ($q) use ($filters) {
                $term = '%'.trim($filters['search']).'%';
                $q->where(function ($nested) use ($term) {
                    $nested->where('po_number', 'like', $term)
                        ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', $term));
                });
            })
            ->latest('order_date')->latest('id')->paginate(25)->withQueryString();

        $statusSummary = PurchaseOrder::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Procurement/PurchaseOrders/Index', [
            'purchaseOrders' => $orders,
            'filters' => ['status' => $filters['status'] ?? '', 'search' => $filters['search'] ?? ''],
            'statusSummary' => $statusSummary,
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'variants' => VehicleVariant::query()->where('is_active', true)->with('vehicleModel.brand')->orderBy('name')->get(['id', 'vehicle_model_id', 'name', 'code']),
            'spareParts' => SparePart::query()->where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'unit_of_measure']),
        ]);
    }

    public function store(
        StorePurchaseOrderRequest $request,
        DocumentNumberService $numbers,
        AuditLogger $audit,
    ): RedirectResponse {
        $order = DB::transaction(function () use ($request, $numbers, $audit) {
            foreach ($request->validated('items') as $line) {
                if (! empty($line['vehicle_variant_id'])) {
                    VehicleVariant::query()->whereKey($line['vehicle_variant_id'])->where('is_active', true)->firstOrFail();
                } else {
                    SparePart::query()->whereKey($line['spare_part_id'])->where('is_active', true)->firstOrFail();
                }
            }
            $totals = app(PurchaseOrderTotals::class)->calculate($request->validated('items'));

            $order = PurchaseOrder::create([
                'po_number' => $numbers->next('purchase_order', 'PO-'),
                'supplier_id' => $request->integer('supplier_id'),
                'order_date' => $request->date('order_date'),
                'expected_date' => $request->date('expected_date'),
                'status' => 'draft',
                'subtotal' => $totals['subtotal'],
                'tax_total' => $totals['tax_total'],
                'grand_total' => $totals['grand_total'],
                'notes' => $request->validated('notes'),
                'created_by' => $request->user()->id,
            ]);

            foreach ($totals['items'] as $item) {
                $order->items()->create($item + ['received_quantity' => 0]);
            }

            $audit->record('purchase_order.created', $order, [], $order->toArray());

            return $order;
        });

        return to_route('purchase-orders.show', $order)->with('success', 'Purchase order created as draft.');
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder): Response
    {
        abort_unless($request->user()->can('procurement.view'), 403);
        $purchaseOrder->load(['supplier', 'items.variant.vehicleModel.brand', 'items.sparePart', 'goodsReceipts.receivedBy', 'goodsReceipts.items.vehicle.colour', 'goodsReceipts.items.vehicle.stockLocation', 'goodsReceipts.partItems.sparePart', 'goodsReceipts.partItems.location', 'goodsReceipts.partItems.bin']);

        return Inertia::render('Procurement/PurchaseOrders/Show', [
            'purchaseOrder' => $purchaseOrder,
            'locations' => StockLocation::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'partLocations' => PartLocation::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'partBins' => PartBin::query()->where('is_active', true)->orderBy('code')->get(['id', 'part_location_id', 'code']),
            'colours' => Colour::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function approve(Request $request, PurchaseOrder $purchaseOrder, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('procurement.approve'), 403);

        DB::transaction(function () use ($request, $purchaseOrder, $audit) {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($purchaseOrder->id);
            abort_unless($order->status === 'draft', 422, 'Only draft purchase orders can be approved.');
            abort_if($order->items()->count() === 0, 422, 'Purchase order must contain at least one item.');

            $old = $order->only(['status']);
            $order->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
            $audit->record('purchase_order.approved', $order, $old, $order->only(['status', 'approved_by', 'approved_at']));
        });

        return back()->with('success', 'Purchase order approved.');
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('procurement.approve'), 403);

        DB::transaction(function () use ($purchaseOrder, $audit) {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($purchaseOrder->id);
            abort_unless(in_array($order->status, ['draft', 'approved'], true), 422,
                'Only draft or unreceived approved orders can be cancelled.');
            abort_if($order->goodsReceipts()->exists(), 422, 'An order with receipts cannot be cancelled.');

            $old = $order->only(['status']);
            $order->update(['status' => 'cancelled']);
            $audit->record('purchase_order.cancelled', $order, $old, $order->only(['status']));
        });

        return back()->with('success', 'Purchase order cancelled.');
    }
}
