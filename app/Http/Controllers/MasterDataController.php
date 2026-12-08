<?php

namespace App\Http\Controllers;

use App\Models\Colour;
use App\Models\InvoiceCatalogueItem;
use App\Models\PaymentMethod;
use App\Models\QuotationCatalogueItem;
use App\Models\ServiceCategory;
use App\Models\ServiceAppointmentSource;
use App\Models\ServiceEstimateCatalogueItem;
use App\Models\StockLocation;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        return Inertia::render('Settings/MasterData/Index', [
            'stockLocations' => StockLocation::orderBy('name')->get(),
            'colours' => Colour::orderBy('name')->get(),
            'serviceCategories' => ServiceCategory::orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::orderBy('name')->get(),
            'quotationItems' => QuotationCatalogueItem::orderBy('name')->get(),
            'invoiceItems' => InvoiceCatalogueItem::orderBy('name')->get(),
            'serviceEstimateItems' => ServiceEstimateCatalogueItem::orderBy('name')->get(),
            'appointmentSources' => ServiceAppointmentSource::orderBy('name')->get(),
            'canManage' => $request->user()->can('settings.manage'),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'type' => ['required', Rule::in(['stock_location', 'colour', 'service_category', 'payment_method'])],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique(match ($request->input('type')) { 'stock_location' => 'stock_locations', 'colour' => 'colours', 'service_category' => 'service_categories', 'payment_method' => 'payment_methods', default => 'brands' }, 'code')],
            'description' => ['nullable', 'string', 'max:2000'],
            'hex_code' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'default_labour_rate' => ['nullable', 'numeric', 'min:0'],
            'requires_reference' => ['nullable', 'boolean'],
        ]);

        $model = match ($data['type']) {
            'stock_location', 'stock-location' => StockLocation::class,
            'colour' => Colour::class,
            'service_category', 'service-category' => ServiceCategory::class,
            'payment_method', 'payment-method' => PaymentMethod::class,
        };

        $payload = match ($data['type']) {
            'stock_location' => ['name' => $data['name'], 'code' => $data['code'], 'address' => $data['description'] ?? null],
            'colour' => ['name' => $data['name'], 'code' => $data['code'], 'hex_code' => $data['hex_code'] ?? null],
            'service_category' => ['name' => $data['name'], 'code' => $data['code'], 'description' => $data['description'] ?? null, 'default_labour_rate' => $data['default_labour_rate'] ?? 0],
            'payment_method' => ['name' => $data['name'], 'code' => $data['code'], 'requires_reference' => $data['requires_reference'] ?? false],
        };

        $record = $model::create($payload + ['is_active' => true]);
        $audit->record('master_data.created', $record, [], $record->toArray());

        return back()->with('success', 'Master record created.');
    }

    public function update(Request $request, string $type, int $id, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $model = match ($type) {
            'stock-location' => StockLocation::class,
            'colour' => Colour::class,
            'service-category' => ServiceCategory::class,
            'payment-method' => PaymentMethod::class,
            default => abort(404),
        };
        $record = $model::findOrFail($id);

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique($record->getTable(), 'code')->ignore($record->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'hex_code' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'default_labour_rate' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'requires_reference' => ['nullable', 'boolean'],
        ];
        $data = $request->validate($rules);

        $payload = match ($type) {
            'stock-location' => ['name' => $data['name'], 'code' => $data['code'], 'address' => $data['description'] ?? null],
            'colour' => ['name' => $data['name'], 'code' => $data['code'] ?: null, 'hex_code' => $data['hex_code'] ?? null],
            'service-category' => ['name' => $data['name'], 'code' => $data['code'], 'description' => $data['description'] ?? null, 'default_labour_rate' => $data['default_labour_rate'] ?? 0],
            'payment-method' => ['name' => $data['name'], 'code' => $data['code'], 'requires_reference' => $data['requires_reference'] ?? false],
        };

        $old = $record->only(array_keys($payload));
        $record->update($payload);
        $audit->record('master_data.updated', $record, $old, $record->only(array_keys($payload)));

        return back()->with('success', 'Master record updated.');
    }

    public function storeQuotationItem(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('quotation_catalogue_items', 'code')],
            'description' => ['required', 'string', 'max:240'],
            'default_unit_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $record = QuotationCatalogueItem::create($data + ['is_active' => true]);
        $audit->record('quotation_catalogue_item.created', $record, [], $record->toArray());

        return back()->with('success', 'Quotation item created.');
    }

    public function updateQuotationItem(Request $request, QuotationCatalogueItem $quotationItem, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('quotation_catalogue_items', 'code')->ignore($quotationItem->id)],
            'description' => ['required', 'string', 'max:240'],
            'default_unit_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $old = $quotationItem->only(array_keys($data));
        $quotationItem->update($data);
        $audit->record('quotation_catalogue_item.updated', $quotationItem, $old, $quotationItem->only(array_keys($data)));

        return back()->with('success', 'Quotation item updated.');
    }

    public function deactivateQuotationItem(Request $request, QuotationCatalogueItem $quotationItem, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $old = $quotationItem->only(['is_active']);
        $quotationItem->update(['is_active' => false]);
        $audit->record('quotation_catalogue_item.deactivated', $quotationItem, $old, $quotationItem->only(['is_active']));

        return back()->with('success', 'Quotation item deactivated.');
    }


    public function storeInvoiceItem(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('invoice_catalogue_items', 'code')],
            'description' => ['required', 'string', 'max:240'],
            'default_unit_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $record = InvoiceCatalogueItem::create($data + ['is_active' => true]);
        $audit->record('invoice_catalogue_item.created', $record, [], $record->toArray());

        return back()->with('success', 'Invoice item created.');
    }

    public function updateInvoiceItem(Request $request, InvoiceCatalogueItem $invoiceItem, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('invoice_catalogue_items', 'code')->ignore($invoiceItem->id)],
            'description' => ['required', 'string', 'max:240'],
            'default_unit_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $old = $invoiceItem->only(array_keys($data));
        $invoiceItem->update($data);
        $audit->record('invoice_catalogue_item.updated', $invoiceItem, $old, $invoiceItem->only(array_keys($data)));

        return back()->with('success', 'Invoice item updated.');
    }

    public function deactivateInvoiceItem(Request $request, InvoiceCatalogueItem $invoiceItem, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $old = $invoiceItem->only(['is_active']);
        $invoiceItem->update(['is_active' => false]);
        $audit->record('invoice_catalogue_item.deactivated', $invoiceItem, $old, $invoiceItem->only(['is_active']));

        return back()->with('success', 'Invoice item deactivated.');
    }


    public function storeServiceEstimateItem(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('service_estimate_catalogue_items', 'code')],
            'item_type' => ['required', Rule::in(['labour', 'other'])],
            'description' => ['required', 'string', 'max:240'],
            'default_unit_rate' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $record = ServiceEstimateCatalogueItem::create($data + ['is_active' => true]);
        $audit->record('service_estimate_catalogue_item.created', $record, [], $record->toArray());

        return back()->with('success', 'Service estimate item created.');
    }

    public function updateServiceEstimateItem(Request $request, ServiceEstimateCatalogueItem $serviceEstimateItem, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('service_estimate_catalogue_items', 'code')->ignore($serviceEstimateItem->id)],
            'item_type' => ['required', Rule::in(['labour', 'other'])],
            'description' => ['required', 'string', 'max:240'],
            'default_unit_rate' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $old = $serviceEstimateItem->only(array_keys($data));
        $serviceEstimateItem->update($data);
        $audit->record('service_estimate_catalogue_item.updated', $serviceEstimateItem, $old, $serviceEstimateItem->only(array_keys($data)));

        return back()->with('success', 'Service estimate item updated.');
    }

    public function deactivateServiceEstimateItem(Request $request, ServiceEstimateCatalogueItem $serviceEstimateItem, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $old = $serviceEstimateItem->only(['is_active']);
        $serviceEstimateItem->update(['is_active' => false]);
        $audit->record('service_estimate_catalogue_item.deactivated', $serviceEstimateItem, $old, $serviceEstimateItem->only(['is_active']));

        return back()->with('success', 'Service estimate item deactivated.');
    }


    public function storeAppointmentSource(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('service_appointment_sources', 'code')],
        ]);
        $record = ServiceAppointmentSource::create($data + ['is_active' => true]);
        $audit->record('service_appointment_source.created', $record, [], $record->toArray());
        return back()->with('success', 'Appointment source created.');
    }

    public function updateAppointmentSource(Request $request, ServiceAppointmentSource $appointmentSource, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('service_appointment_sources', 'code')->ignore($appointmentSource->id)],
        ]);
        $old = $appointmentSource->only(array_keys($data));
        $appointmentSource->update($data);
        $audit->record('service_appointment_source.updated', $appointmentSource, $old, $appointmentSource->only(array_keys($data)));
        return back()->with('success', 'Appointment source updated.');
    }

    public function deactivateAppointmentSource(Request $request, ServiceAppointmentSource $appointmentSource, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        $old = $appointmentSource->only(['is_active']);
        $appointmentSource->update(['is_active' => false]);
        $audit->record('service_appointment_source.deactivated', $appointmentSource, $old, $appointmentSource->only(['is_active']));
        return back()->with('success', 'Appointment source deactivated.');
    }

    public function deactivate(Request $request, string $type, int $id, AuditLogger $audit)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $model = match ($type) {
            'stock-location' => StockLocation::class,
            'colour' => Colour::class,
            'service-category' => ServiceCategory::class,
            'payment-method' => PaymentMethod::class,
            default => abort(404),
        };

        $record = $model::findOrFail($id);

        if ($type === 'stock-location') {
            abort_if(Vehicle::query()->where('stock_location_id', $record->id)
                ->whereIn('status', ['in_stock', 'reserved', 'allocated', 'pdi_pending', 'ready_for_delivery', 'quarantined'])
                ->exists(), 422, 'This location still contains vehicles. Transfer or otherwise resolve its active stock before deactivation.');
        }

        $old = $record->only(['is_active']);
        $record->update(['is_active' => false]);
        $audit->record('master_data.deactivated', $record, $old, $record->only(['is_active']));

        return back()->with('success', 'Master record deactivated.');
    }
}
