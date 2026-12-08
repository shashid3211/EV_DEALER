<?php
namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Services\OperationalReportService;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationalReportController extends Controller
{
    public function __construct(private OperationalReportService $reports, private \App\Services\AuditLogger $audit) {}

    public function dashboard(ReportFilterRequest $request): InertiaResponse
    {
        return Inertia::render('Reports/Dashboard', [
            'summary' => $this->reports->dashboard($this->filters($request)),
            'filters' => $request->validated(),
        ]);
    }

    public function show(ReportFilterRequest $request, string $report): InertiaResponse
    {
        $method = $this->method($report);
        $rows = $this->reports->{$method}($this->filters($request));
        return Inertia::render('Reports/Show', [
            'report' => $report, 'rows' => $rows,
            'filters' => $request->validated(),
            'columns' => array_keys($rows[0] ?? []),
        ]);
    }

    public function export(ReportFilterRequest $request, string $report): StreamedResponse
    {
        abort_unless($request->user()->can('reports.operational.export'), 403);
        $method = $this->method($report);
        $rows = $this->reports->{$method}($this->filters($request));
        $this->audit->record('report.exported', null, [], ['report' => $report, 'from' => $request->range()['from']->toDateString(), 'to' => $request->range()['to']->toDateString(), 'row_count' => count($rows)]);
        $filename = 'ev-dms-' . $report . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($rows) {
                fputcsv($out, array_keys($rows[0]));
                foreach ($rows as $row) fputcsv($out, array_map(function ($value) {
                    $isText = is_string($value);
                    $value = is_scalar($value) || $value === null ? (string) ($value ?? '') : json_encode($value);
                    // Prefix formula-leading text so spreadsheet applications treat it as data.
                    return $isText && preg_match('/^[\s]*[=+@\-]/u', $value) ? "'" . $value : $value;
                }, array_values($row)));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function method(string $report): string
    {
        $map = [
            'sales' => 'sales', 'invoices' => 'invoices', 'receipts' => 'receipts', 'brand-models' => 'brandModels', 'enquiries' => 'enquiries', 'inventory' => 'inventory',
            'procurement' => 'procurement', 'service' => 'service', 'parts' => 'parts', 'part-stock' => 'partStock', 'stock-counts' => 'stockCounts',
            'warranty' => 'warranty', 'feedback' => 'feedback',
        ];
        abort_unless(isset($map[$report]), 404);
        return $map[$report];
    }

    private function filters(ReportFilterRequest $request): array
    {
        return [...$request->range(), ...$request->validated()];
    }
}
