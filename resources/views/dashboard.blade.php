@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['label' => 'Startups', 'value' => number_format($kpis['startups']), 'icon' => 'building-2'],
            ['label' => 'IPR Records', 'value' => number_format($kpis['iprRecords']), 'icon' => 'badge-check'],
            ['label' => 'Innovation Items', 'value' => number_format($kpis['innovationItems']), 'icon' => 'lightbulb'],
            ['label' => 'Open Milestones', 'value' => number_format($kpis['openMilestones']), 'icon' => 'list-checks'],
            ['label' => 'Approved Grants', 'value' => 'Rs '.number_format((float) $kpis['grantsAllocated'], 0), 'icon' => 'indian-rupee'],
        ] as $kpi)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">{{ $kpi['label'] }}</span>
                    <i data-lucide="{{ $kpi['icon'] }}" class="h-4 w-4 text-slate-400"></i>
                </div>
                <div class="mt-3 text-3xl font-bold">{{ $kpi['value'] }}</div>
            </div>
        @endforeach
    </section>

    <section class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h2 class="font-semibold">Startups By State</h2>
                <div class="mt-4 h-72">
                    <canvas id="stateChart"></canvas>
                </div>
                @if ($stateLabels->isEmpty())
                    <div class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-600">No scraped startup rows are available yet.</div>
                @endif
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h2 class="font-semibold">Startups By Sector</h2>
                <div class="mt-4 h-72">
                    <canvas id="sectorChart"></canvas>
                </div>
                @if ($sectorLabels->isEmpty())
                    <div class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-600">No sector distribution is available yet.</div>
                @endif
            </div>
        </div>

        <livewire:source-health />
    </section>

    <section class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold">Latest Recognized Startups</h2>
                <a href="{{ route('startups.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-700 hover:text-slate-950">
                    Open
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse ($latestStartups as $startup)
                    <a href="{{ route('startups.show', $startup) }}" class="block px-4 py-3 hover:bg-slate-50">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="font-medium">{{ $startup->name }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ collect([$startup->dpiit_number, $startup->city, $startup->state, $startup->sector])->filter()->implode(' / ') }}</div>
                            </div>
                            <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">{{ str_replace('_', ' ', $startup->status) }}</span>
                        </div>
                    </a>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No recognized startup profiles have been ingested.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold">Startup Source Coverage</h2>
            </div>
            <div class="divide-y divide-slate-200">
                @foreach ($startupSources as $source)
                    <div class="px-4 py-3">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <div class="font-medium">{{ $source->name }}</div>
                                <div class="text-xs text-slate-500">{{ optional($source->last_successful_fetch_at)->diffForHumans() ?? 'not fetched' }}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold">{{ number_format($source->startup_count) }}</div>
                                <div class="text-xs uppercase tracking-wide text-slate-500">{{ $source->status }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold">Latest Ingestion Runs</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Source</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Stored</th>
                            <th class="px-4 py-3">Finished</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($latestRuns as $run)
                            <tr>
                                <td class="px-4 py-3">{{ $run->dataSource->name }}</td>
                                <td class="px-4 py-3">{{ $run->status }}</td>
                                <td class="px-4 py-3">{{ number_format($run->items_stored) }}</td>
                                <td class="px-4 py-3">{{ optional($run->finished_at)->diffForHumans() ?? 'running' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-slate-500">No ingestion runs have completed.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold">Observed Metrics</h2>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse ($topMetrics as $metric)
                    <div class="px-4 py-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="font-medium">{{ $metric->metric_label }}</div>
                            <div class="text-lg font-bold">{{ number_format((float) $metric->metric_value) }} {{ $metric->unit }}</div>
                        </div>
                        <div class="text-xs text-slate-500">{{ collect([$metric->state, $metric->sector, $metric->industry, $metric->period])->filter()->implode(' / ') }}</div>
                    </div>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No metrics have been ingested.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
window.addEventListener('load', () => {
    const stateLabels = @json($stateLabels);
    const stateValues = @json($stateValues);
    const sectorLabels = @json($sectorLabels);
    const sectorValues = @json($sectorValues);

    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    };

    if (window.Chart && stateLabels.length) {
        new Chart(document.getElementById('stateChart'), {
            type: 'bar',
            data: { labels: stateLabels, datasets: [{ data: stateValues, backgroundColor: '#0f172a' }] },
            options: chartOptions
        });
    }

    if (window.Chart && sectorLabels.length) {
        new Chart(document.getElementById('sectorChart'), {
            type: 'bar',
            data: { labels: sectorLabels, datasets: [{ data: sectorValues, backgroundColor: '#2563eb' }] },
            options: chartOptions
        });
    }
});
</script>
@endpush
