<?php

namespace App\Http\Controllers;

use App\Models\DataSource;
use App\Models\InnovationItem;
use App\Models\IprRecord;
use App\Models\Startup;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index', [
            'sourceCount' => DataSource::query()->count(),
            'startupCount' => Startup::query()->count(),
            'iprCount' => IprRecord::query()->count(),
            'innovationCount' => InnovationItem::query()->count(),
        ]);
    }

    public function csv(): StreamedResponse
    {
        return Response::streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['type', 'name_or_title', 'state', 'sector_or_category', 'status', 'source_url', 'last_seen_at']);

            Startup::query()->chunk(200, function ($startups) use ($handle): void {
                foreach ($startups as $startup) {
                    fputcsv($handle, [
                        'startup',
                        $startup->name,
                        $startup->state,
                        $startup->sector,
                        $startup->status,
                        $startup->source_url,
                        optional($startup->last_seen_at)->toIso8601String(),
                    ]);
                }
            });

            IprRecord::query()->chunk(200, function ($records) use ($handle): void {
                foreach ($records as $record) {
                    fputcsv($handle, [
                        'ipr_record',
                        $record->title ?: $record->application_number,
                        null,
                        $record->ipr_type,
                        $record->status,
                        $record->source_url,
                        optional($record->last_seen_at)->toIso8601String(),
                    ]);
                }
            });

            InnovationItem::query()->chunk(200, function ($items) use ($handle): void {
                foreach ($items as $item) {
                    fputcsv($handle, [
                        'innovation_item',
                        $item->title,
                        $item->state,
                        $item->category,
                        null,
                        $item->source_url,
                        optional($item->last_seen_at)->toIso8601String(),
                    ]);
                }
            });

            fclose($handle);
        }, 'startup-ipr-monitor-report.csv', ['Content-Type' => 'text/csv']);
    }

    public function pdf(Request $request)
    {
        $html = view('reports.pdf', [
            'generatedBy' => $request->user(),
            'generatedAt' => now(),
            'sources' => DataSource::query()->orderBy('name')->get(),
            'startupCount' => Startup::query()->count(),
            'iprCount' => IprRecord::query()->count(),
            'innovationCount' => InnovationItem::query()->count(),
            'topStates' => Startup::query()
                ->selectRaw('state, count(*) as total')
                ->whereNotNull('state')
                ->groupBy('state')
                ->orderByDesc('total')
                ->limit(10)
                ->get(),
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="startup-ipr-monitor-report.pdf"',
        ]);
    }
}
