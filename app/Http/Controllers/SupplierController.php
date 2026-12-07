<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Models\Supplier;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('procurement.view'), 403);

        $suppliers = Supplier::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $q->where('name', 'like', $term)
                    ->orWhere('supplier_code', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            })
            ->orderBy('name')->paginate(25)->withQueryString();

        return Inertia::render('Procurement/Suppliers/Index', [
            'suppliers' => $suppliers,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(StoreSupplierRequest $request, AuditLogger $audit): RedirectResponse
    {
        $supplier = Supplier::create($request->validated() + [
            'supplier_code' => 'SUP-'.strtoupper(bin2hex(random_bytes(4))),
            'is_active' => true,
        ]);
        $audit->record('supplier.created', $supplier, [], $supplier->toArray());

        return to_route('suppliers.index')->with('success', 'Supplier created.');
    }

    public function update(StoreSupplierRequest $request, Supplier $supplier, AuditLogger $audit): RedirectResponse
    {
        $old = $supplier->only([
            'name', 'contact_person', 'phone', 'email', 'gstin', 'pan_number', 'address', 'is_active',
        ]);
        $supplier->update($request->validated());
        $audit->record('supplier.updated', $supplier, $old, $supplier->only(array_keys($old)));

        return back()->with('success', 'Supplier updated.');
    }

    public function deactivate(Request $request, Supplier $supplier, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('procurement.manage'), 403);
        abort_if($supplier->purchaseOrders()->whereIn('status', ['draft', 'approved', 'partially_received'])->exists(),
            422, 'Supplier has open purchase orders. Complete or cancel them before deactivation.');

        $old = $supplier->only(['is_active']);
        $supplier->update(['is_active' => false]);
        $audit->record('supplier.deactivated', $supplier, $old, $supplier->only(['is_active']));

        return back()->with('success', 'Supplier deactivated.');
    }
}
