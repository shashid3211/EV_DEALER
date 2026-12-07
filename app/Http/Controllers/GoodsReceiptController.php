<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Http\Requests\StoreGoodsReceiptRequest;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\GoodsReceiptPartItem;
use App\Models\PartBin;
use App\Models\PartLocation;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Vehicle;
use App\Models\VehicleMovement;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\SparePartInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class GoodsReceiptController extends Controller
{
    public function store(
        StoreGoodsReceiptRequest $request,
        PurchaseOrder $purchaseOrder,
        DocumentNumberService $numbers,
        AuditLogger $audit,
        SparePartInventoryService $partInventory,
    ): RedirectResponse {
        $receipt = DB::transaction(function () use ($request, $purchaseOrder, $numbers, $audit, $partInventory) {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($purchaseOrder->id);
            abort_unless(in_array($order->status, ['approved', 'partially_received'], true),
                422, 'Goods can only be received against an approved purchase order.');

            $receipt = GoodsReceipt::create([
                'grn_number' => $numbers->next('goods_receipt', 'GRN-'),
                'purchase_order_id' => $order->id,
                'supplier_id' => $order->supplier_id,
                'received_at' => $request->validated('received_at'),
                'status' => 'posted',
                'delivery_note_number' => $request->validated('delivery_note_number'),
                'remarks' => $request->validated('remarks'),
                'received_by' => $request->user()->id,
            ]);

            foreach ($request->validated('items') as $receivedLine) {
                $poItem = PurchaseOrderItem::query()->where('purchase_order_id', $order->id)
                    ->lockForUpdate()->findOrFail($receivedLine['purchase_order_item_id']);
                $remaining = (float) $poItem->quantity - (float) $poItem->received_quantity;

                if ($poItem->spare_part_id) {
                    abort_unless(isset($receivedLine['parts']), 422, 'This purchase line requires spare-parts receipt details.');
                    $partData = $receivedLine['parts'];
                    $qty = (float) $partData['quantity_received'];
                    abort_if($qty > $remaining, 422, "Receipt quantity exceeds remaining quantity for PO item {$poItem->id}.");
                    PartLocation::whereKey($partData['part_location_id'])->where('is_active', true)->firstOrFail();
                    if (! empty($partData['part_bin_id'])) {
                        PartBin::whereKey($partData['part_bin_id'])
                            ->where('part_location_id', $partData['part_location_id'])
                            ->where('is_active', true)->firstOrFail();
                    }

                    $partReceipt = GoodsReceiptPartItem::create([
                        'goods_receipt_id' => $receipt->id,
                        'purchase_order_item_id' => $poItem->id,
                        'spare_part_id' => $poItem->spare_part_id,
                        'part_location_id' => $partData['part_location_id'],
                        'part_bin_id' => $partData['part_bin_id'] ?? null,
                        'quantity_received' => $qty,
                        'unit_cost' => $poItem->unit_cost,
                        'remarks' => $partData['remarks'] ?? null,
                    ]);

                    $partInventory->move(
                        (int) $poItem->spare_part_id,
                        (int) $partData['part_location_id'],
                        isset($partData['part_bin_id']) ? (int) $partData['part_bin_id'] : null,
                        $qty,
                        'purchase_receipt',
                        (int) $request->user()->id,
                        GoodsReceiptPartItem::class,
                        (int) $partReceipt->id,
                        (float) $poItem->unit_cost,
                        "Received through {$receipt->grn_number}",
                    );
                    $poItem->increment('received_quantity', $qty);
                    continue;
                }

                abort_unless($poItem->vehicle_variant_id, 422, 'Purchase order line has no recognized inventory item.');
                abort_unless(isset($receivedLine['vehicles']), 422, 'This purchase line requires serialized vehicle details.');
                $incomingQty = count($receivedLine['vehicles']);
                abort_if($incomingQty > $remaining, 422,
                    "Receipt quantity exceeds remaining quantity for PO item {$poItem->id}.");

                foreach ($receivedLine['vehicles'] as $unit) {
                    $vehicle = Vehicle::create([
                        'vehicle_variant_id' => $poItem->vehicle_variant_id,
                        'colour_id' => $unit['colour_id'] ?? null,
                        'stock_location_id' => $unit['stock_location_id'],
                        'vin' => $unit['vin'] ?? null,
                        'chassis_number' => $unit['chassis_number'],
                        'motor_serial_number' => $unit['motor_serial_number'] ?? null,
                        'manufacturing_month' => $unit['manufacturing_month'] ?? null,
                        'manufacturing_year' => $unit['manufacturing_year'] ?? null,
                        'purchase_date' => $order->order_date,
                        'purchase_cost' => $poItem->unit_cost,
                        'status' => VehicleStatus::IN_STOCK,
                    ]);
                    GoodsReceiptItem::create([
                        'goods_receipt_id' => $receipt->id,
                        'purchase_order_item_id' => $poItem->id,
                        'vehicle_id' => $vehicle->id,
                        'vehicle_variant_id' => $vehicle->vehicle_variant_id,
                        'chassis_number' => $vehicle->chassis_number,
                        'vin' => $vehicle->vin,
                        'motor_serial_number' => $vehicle->motor_serial_number,
                        'colour_id' => $vehicle->colour_id,
                        'stock_location_id' => $vehicle->stock_location_id,
                        'unit_cost' => $poItem->unit_cost,
                    ]);
                    VehicleMovement::create([
                        'vehicle_id' => $vehicle->id,
                        'to_location_id' => $vehicle->stock_location_id,
                        'movement_type' => 'purchase_receipt',
                        'reference_type' => GoodsReceipt::class,
                        'reference_id' => $receipt->id,
                        'moved_at' => now(),
                        'moved_by' => $request->user()->id,
                        'notes' => "Received through {$receipt->grn_number}",
                    ]);
                }
                $poItem->increment('received_quantity', $incomingQty);
            }

            $order->refresh()->load('items');
            $fullyReceived = $order->items->every(
                fn ($item) => (float) $item->received_quantity >= (float) $item->quantity
            );
            $order->update(['status' => $fullyReceived ? 'received' : 'partially_received']);

            $audit->record('goods_receipt.posted', $receipt, [], [
                'grn_number' => $receipt->grn_number,
                'purchase_order_id' => $order->id,
                'received_vehicle_count' => $receipt->items()->count(),
                'received_part_line_count' => $receipt->partItems()->count(),
            ]);
            return $receipt;
        });

        return to_route('purchase-orders.show', $purchaseOrder)
            ->with('success', "Goods receipt {$receipt->grn_number} posted and inventory updated.");
    }
}
