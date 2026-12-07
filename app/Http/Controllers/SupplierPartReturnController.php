<?php

namespace App\Http\Controllers;

use App\Models\PartBin;
use App\Models\PartLocation;
use App\Models\PurchaseOrder;
use App\Models\SupplierPartReturn;
use App\Models\SupplierPartReturnItem;
use App\Models\SparePart;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\SparePartInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierPartReturnController extends Controller
{
    public function store(Request $request, DocumentNumberService $numbers, AuditLogger $audit, SparePartInventoryService $inventory)
    {
        abort_unless($request->user()->can('parts.supplier-returns.manage'), 403);
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'part_location_id' => ['required', 'exists:part_locations,id'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.spare_part_id' => ['required', 'exists:spare_parts,id'],
            'lines.*.part_bin_id' => ['nullable', 'exists:part_bins,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
        ]);

        $return = DB::transaction(function () use ($request, $data, $numbers, $audit, $inventory) {
            PartLocation::whereKey($data['part_location_id'])->where('is_active', true)->firstOrFail();
            if (! empty($data['purchase_order_id'])) {
                $po = PurchaseOrder::query()->lockForUpdate()->findOrFail($data['purchase_order_id']);
                abort_unless((int) $po->supplier_id === (int) $data['supplier_id'], 422, 'Selected purchase order does not belong to this supplier.');
            }

            $return = SupplierPartReturn::create([
                'return_number' => $numbers->next('supplier_part_return', 'SPR-'),
                'supplier_id' => $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'part_location_id' => $data['part_location_id'],
                'status' => 'posted',
                'reason' => $data['reason'],
                'returned_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            foreach ($data['lines'] as $line) {
                if (! empty($line['part_bin_id'])) {
                    PartBin::whereKey($line['part_bin_id'])->where('part_location_id', $data['part_location_id'])
                        ->where('is_active', true)->firstOrFail();
                }
                $part = SparePart::query()->findOrFail($line['spare_part_id']);
                $returnLine = SupplierPartReturnItem::create([
                    'supplier_part_return_id' => $return->id,
                    'spare_part_id' => $part->id,
                    'part_bin_id' => $line['part_bin_id'] ?? null,
                    'quantity' => $line['quantity'],
                    'unit_cost' => $part->average_cost,
                ]);
                $inventory->move(
                    (int) $part->id,
                    (int) $data['part_location_id'],
                    isset($line['part_bin_id']) ? (int) $line['part_bin_id'] : null,
                    -1 * (float) $line['quantity'],
                    'supplier_return',
                    (int) $request->user()->id,
                    SupplierPartReturnItem::class,
                    (int) $returnLine->id,
                    (float) $part->average_cost,
                    "{$return->return_number} — {$data['reason']}",
                );
            }

            $audit->record('supplier_part_return.posted', $return, [], [
                'return_number' => $return->return_number,
                'supplier_id' => $return->supplier_id,
                'purchase_order_id' => $return->purchase_order_id,
                'part_location_id' => $return->part_location_id,
                'line_count' => $return->items()->count(),
                'reason' => $return->reason,
            ]);
            return $return;
        });

        return back()->with('success', "Supplier return {$return->return_number} posted.");
    }
}
