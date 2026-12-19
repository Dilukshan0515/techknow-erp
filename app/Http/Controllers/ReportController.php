<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:reports.view')];
    }

    public function index(Request $request, ReportService $r)
    {
        [$from, $to] = $this->dates($request, $r);

        $category = $r->byCategory($from, $to);
        $products = $r->topProducts($from, $to);
        $methods = $r->paymentMethods($from, $to);

        return view('reports.index', [
            'from' => $from,
            'to' => $to,
            'cur' => Setting::get('currency', 'Rs.'),
            's' => $r->summary($from, $to),
            'products' => $products,
            'customers' => $r->topCustomers($from, $to),
            'chart' => [
                'daily' => $r->daily($from, $to),
                'category' => ['labels' => $category->pluck('name'), 'values' => $category->pluck('total')->map(fn ($v) => (float) $v)],
                'methods' => ['labels' => $methods->pluck('name'), 'values' => $methods->pluck('total')],
                'products' => [
                    'labels' => $products->pluck('name'),
                    'revenue' => $products->pluck('revenue')->map(fn ($v) => (float) $v),
                    'profit' => $products->pluck('profit')->map(fn ($v) => (float) $v),
                ],
            ],
        ]);
    }

    public function inventory(ReportService $r)
    {
        $data = $r->inventory();

        return view('reports.inventory', $data + [
            'cur' => Setting::get('currency', 'Rs.'),
            'chart' => ['category' => [
                'labels' => $data['byCategory']->pluck('name'),
                'values' => $data['byCategory']->pluck('cost')->map(fn ($v) => (float) $v),
            ]],
        ]);
    }

    public function export(Request $request, string $type, ReportService $r)
    {
        abort_unless(in_array($type, ['sales', 'payments', 'receivables', 'inventory'], true), 404);

        [$from, $to] = $this->dates($request, $r);
        [$headings, $rows] = $r->exportRows($type, $from, $to);

        ActivityLog::record('export', null, "Exported {$type} report ({$from->toDateString()} to {$to->toDateString()})");

        $name = "techknow-{$type}-{$from->toDateString()}_{$to->toDateString()}.csv";

        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headings);
            foreach ($rows as $row) {
                fputcsv($out, array_map(
                    fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'" . $v : $v,
                    $row instanceof \Illuminate\Support\Collection ? $row->all() : $row
                ));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function dates(Request $request, ReportService $r): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);

        return $r->range($request->from, $request->to);
    }
}
