<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuotationRequest;
use App\Models\Quotation;
use App\Models\QuotationCatalogueItem;
use App\Models\Customer;
use App\Models\CustomerNotificationLog;
use App\Models\VehicleVariant;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\SalesPricingService;
use App\Services\PdfDocumentService;
use App\Services\CustomerNotificationService;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('sales.view'), 403);

        $quotations = Quotation::query()->with('customer')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $q->where(function ($search) use ($term) {
                    $search->where('quotation_number', 'like', $term)
                        ->orWhereHas('customer', fn ($c) => $c->where('phone', 'like', $term)
                            ->orWhere('first_name', 'like', $term)
                            ->orWhere('business_name', 'like', $term));
                });
            })
            ->latest()->paginate(25)->withQueryString();

        return Inertia::render('Sales/Quotations/Index', [
            'quotations' => $quotations,
            'filters' => $request->only('status', 'search'),
            'customers' => Customer::query()->where('is_active', true)->orderBy('first_name')->limit(500)->get(['id', 'first_name', 'last_name', 'business_name', 'phone']),
            'variants' => VehicleVariant::query()->with('vehicleModel.brand')->where('is_active', true)->orderBy('name')->get(['id', 'vehicle_model_id', 'name', 'code', 'ex_showroom_price']),
            'quotationItems' => QuotationCatalogueItem::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'description', 'default_unit_price', 'default_tax_rate']),
        ]);
    }

    public function store(
        StoreQuotationRequest $request,
        DocumentNumberService $numbers,
        SalesPricingService $pricing,
        AuditLogger $audit,
    ): RedirectResponse {
        $quotation = DB::transaction(function () use ($request, $numbers, $pricing, $audit) {
            $totals = $pricing->calculate($request->validated('items'));
            $quotation = Quotation::create([
                'quotation_number' => $numbers->next('quotation', 'QUO-'),
                'customer_id' => $request->integer('customer_id'),
                'lead_id' => $request->integer('lead_id') ?: null,
                'valid_until' => $request->date('valid_until'),
                'status' => 'draft',
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'tax_total' => $totals['tax_total'],
                'grand_total' => $totals['grand_total'],
                'notes' => $request->validated('notes'),
                'created_by' => $request->user()->id,
            ]);

            foreach ($totals['items'] as $item) {
                $quotation->items()->create($item);
            }

            $audit->record('quotation.created', $quotation, [], $quotation->toArray());

            return $quotation;
        });

        return to_route('quotations.show', $quotation)->with('success', 'Quotation created.');
    }

    public function downloadPdf(Request $request, Quotation $quotation, PdfDocumentService $documents)
    {
        abort_unless($request->user()->can('sales.view'), 403);

        $quotation->load(['customer', 'items.variant.vehicleModel.brand']);
        $path = $documents->store(
            'documents.sales.quotation',
            ['quotation' => $quotation],
            'generated-documents/quotations',
        );

        return Storage::disk('local')->download(
            $path,
            $quotation->quotation_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function sendPdfViaWhatsApp(
        Request $request,
        Quotation $quotation,
        PdfDocumentService $documents,
        CustomerNotificationService $notifications,
    ): RedirectResponse {
        abort_unless($request->user()->can('sales.view'), 403);

        $quotation->load(['customer', 'items.variant.vehicleModel.brand']);
        $generatedPath = $documents->store(
            'documents.sales.quotation',
            ['quotation' => $quotation],
            'generated-documents/quotations',
        );
        $whatsappPath = 'whatsapp-documents/quotations/'.Str::uuid().'.pdf';
        $disk = Storage::disk('local');

        try {
            if (! $disk->copy($generatedPath, $whatsappPath)) {
                throw new \RuntimeException('Unable to prepare the quotation PDF for WhatsApp delivery.');
            }

            $log = $notifications->queueDocument(
                $quotation->customer_id,
                'quotation_document',
                [
                    'document_number' => $quotation->quotation_number,
                    'customer_name' => trim(($quotation->customer->first_name ?? '').' '.($quotation->customer->last_name ?? '')),
                ],
                $whatsappPath,
                $quotation->quotation_number.'.pdf',
                'Quotation '.$quotation->quotation_number,
                'quotation:'.$quotation->id.':pdf:'.($quotation->updated_at?->timestamp ?? $quotation->id),
            );

            if (data_get($log->metadata, 'document.path') !== $whatsappPath) {
                $disk->delete($whatsappPath);
            }
        } catch (\Throwable $exception) {
            $disk->delete($whatsappPath);
            throw $exception;
        }

        return back()->with('success', 'Quotation PDF queued for WhatsApp delivery. Delivery requires the customer’s active WhatsApp consent.');
    }

    public function show(Request $request, Quotation $quotation): Response
    {
        abort_unless($request->user()->can('sales.view'), 403);
        $quotation->load(['customer', 'lead', 'items.variant.vehicleModel.brand']);

        $whatsappDeliveries = CustomerNotificationLog::query()
            ->where('customer_id', $quotation->customer_id)
            ->whereHas('template', fn ($query) => $query->where('code', 'quotation_document'))
            ->where('metadata->document->filename', $quotation->quotation_number.'.pdf')
            ->latest('id')
            ->limit(10)
            ->get(['id', 'status', 'provider_reference', 'failure_reason', 'scheduled_at', 'sent_at', 'delivered_at', 'read_at', 'attempts', 'created_at', 'retry_of_notification_id', 'metadata']);
        $whatsappDelivery = $whatsappDeliveries->first();

        return Inertia::render('Sales/Quotations/Show', [
            'quotation' => $quotation,
            'whatsappDelivery' => $whatsappDelivery,
            'whatsappDeliveries' => $whatsappDeliveries,
            'canRetryWhatsApp' => $request->user()->can('notifications.logs.retry'),
        ]);
    }

    public function submitForApproval(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()->can('sales.create'), 403);
        abort_unless($quotation->status === 'draft', 422, 'Only draft quotations can be submitted.');
        $quotation->update(['status' => 'pending_approval']);

        return back()->with('success', 'Quotation submitted for approval.');
    }

    public function approve(Request $request, Quotation $quotation, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('sales.discount.approve'), 403);
        abort_unless($quotation->status === 'pending_approval', 422, 'Quotation is not awaiting approval.');

        DB::transaction(function () use ($request, $quotation, $audit) {
            $locked = Quotation::query()->lockForUpdate()->findOrFail($quotation->id);
            abort_unless($locked->status === 'pending_approval', 422);
            $locked->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
            $audit->record('quotation.approved', $locked, ['status' => 'pending_approval'],
                ['status' => 'approved', 'approved_by' => $request->user()->id]);
        });

        return back()->with('success', 'Quotation approved.');
    }
}
