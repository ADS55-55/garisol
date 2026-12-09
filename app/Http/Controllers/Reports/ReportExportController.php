<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\Reports\PeriodRange;
use App\Services\Reports\ReportCatalog;
use App\Services\Reports\ReportData;
use App\Services\Settings;
use Illuminate\Http\Request;
class ReportExportController extends Controller
{
    public function __invoke(Request $request, string $key, string $format, ReportData $data, AuditService $audit, Settings $settings): \Symfony\Component\HttpFoundation\Response
    {
        abort_unless($request->user()?->can('reports.view'), 403);
        $report = ReportCatalog::find($key);
        abort_unless($report, 404);
        abort_if($report['salary'] && ! $request->user()->can('hr.salary.view'), 403);

        [$from, $to, $label] = PeriodRange::resolve(
            (string) $request->query('period', 'this_month'),
            $request->query('from'),
            $request->query('to')
        );
        $built = $data->run($key, [
            'from' => $from,
            'to' => $to,
            'salesperson' => (string) $request->query('salesperson', ''),
            'customer' => (string) $request->query('customer', ''),
        ]);
        $audit->log('report_export', 'report', null, null, [
            'report' => $key,
            'format' => $format,
            'from' => $from,
            'to' => $to,
            'rows' => count($built['rows']),
        ], module: 'REPORTS', entityLabel: $report['title']);

        if ($format === 'pdf') {
            $html = view('reports.pdf', [
                'report' => $report,
                'rows' => $built['rows'],
                'totals' => $built['totals'],
                'period' => $label,
                'company' => $settings->company(),
            ])->render();

            if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'landscape');

                return $pdf->download($key.'.pdf');
            }

            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$key.'.html"',
            ]);
        }

        if ($format === 'xlsx' || $format === 'excel') {
            $headers = array_column($report['columns'], 'label');
            $rows = [];
            foreach ($built['rows'] as $row) {
                $line = [];
                foreach ($report['columns'] as $column) {
                    $line[] = $row[$column['key']] ?? '';
                }
                $rows[] = $line;
            }
            if ($built['totals']) {
                $line = [];
                foreach ($report['columns'] as $column) {
                    $line[] = $built['totals'][$column['key']] ?? '';
                }
                $rows[] = $line;
            }
            $binary = \App\Support\SimpleXlsx::binary($headers, $rows);

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$key.'.xlsx"',
            ]);
        }

        return response()->streamDownload(function () use ($report, $built) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_column($report['columns'], 'label'));
            foreach ($built['rows'] as $row) {
                $line = [];
                foreach ($report['columns'] as $column) {
                    $line[] = $row[$column['key']] ?? '';
                }
                fputcsv($out, $line);
            }
            if ($built['totals']) {
                $line = [];
                foreach ($report['columns'] as $column) {
                    $line[] = $built['totals'][$column['key']] ?? '';
                }
                fputcsv($out, $line);
            }
            fclose($out);
        }, $key.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
