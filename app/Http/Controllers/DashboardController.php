<?php

namespace App\Http\Controllers;

use App\Models\DataSource;
use App\Models\GrantAllocation;
use App\Models\InnovationItem;
use App\Models\IngestionRun;
use App\Models\IprRecord;
use App\Models\Milestone;
use App\Models\Startup;
use App\Models\StartupMetric;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stateCounts = Startup::query()
            ->selectRaw('state, count(*) as total')
            ->whereNotNull('state')
            ->groupBy('state')
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'state');

        $sectorCounts = Startup::query()
            ->selectRaw('sector, count(*) as total')
            ->whereNotNull('sector')
            ->groupBy('sector')
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'sector');

        return view('dashboard', [
            'kpis' => [
                'startups' => Startup::query()->count(),
                'iprRecords' => IprRecord::query()->count(),
                'innovationItems' => InnovationItem::query()->count(),
                'openMilestones' => Milestone::query()->whereIn('status', ['pending', 'in_progress', 'blocked'])->count(),
                'grantsAllocated' => GrantAllocation::query()->whereIn('status', ['approved', 'disbursed'])->sum('amount'),
            ],
            'latestRuns' => IngestionRun::query()->with('dataSource')->latest()->limit(6)->get(),
            'sources' => DataSource::query()->orderBy('name')->get(),
            'startupSources' => DataSource::query()
                ->where('category', 'startup')
                ->orderBy('name')
                ->get()
                ->map(function (DataSource $source): DataSource {
                    $source->startup_count = Startup::query()->where('data_source_id', $source->id)->count();

                    return $source;
                }),
            'latestStartups' => Startup::query()->with('dataSource')->latest('last_seen_at')->limit(8)->get(),
            'topMetrics' => StartupMetric::query()->latest('observed_at')->limit(6)->get(),
            'stateLabels' => $stateCounts->keys()->values(),
            'stateValues' => $stateCounts->values(),
            'sectorLabels' => $sectorCounts->keys()->values(),
            'sectorValues' => $sectorCounts->values(),
        ]);
    }
}
