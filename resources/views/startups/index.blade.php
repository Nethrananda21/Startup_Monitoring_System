@extends('layouts.app')

@section('title', 'Startups')

@section('content')
<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Visible Startups', 'value' => number_format($stats['total']), 'icon' => 'building-2'],
            ['label' => 'DPIIT Recognized', 'value' => number_format($stats['recognized']), 'icon' => 'badge-check'],
            ['label' => 'States Covered', 'value' => number_format($stats['states']), 'icon' => 'map-pin'],
            ['label' => 'Sectors Covered', 'value' => number_format($stats['sectors']), 'icon' => 'layers-3'],
        ] as $stat)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</span>
                    <i data-lucide="{{ $stat['icon'] }}" class="h-4 w-4 text-slate-400"></i>
                </div>
                <div class="mt-3 text-3xl font-bold">{{ $stat['value'] }}</div>
            </div>
        @endforeach
    </section>

    <form class="grid gap-3 rounded-lg border border-slate-200 bg-white p-4 lg:grid-cols-[1.3fr_repeat(4,1fr)_auto_auto]" method="GET">
        <input name="search" value="{{ $search }}" placeholder="Search name, DPIIT, sector, state, city" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select name="state" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All states</option>
            @foreach ($states as $state)
                <option value="{{ $state }}" @selected(($filters['state'] ?? '') === $state)>{{ $state }}</option>
            @endforeach
        </select>
        <select name="sector" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All sectors</option>
            @foreach ($sectors as $sector)
                <option value="{{ $sector }}" @selected(($filters['sector'] ?? '') === $sector)>{{ $sector }}</option>
            @endforeach
        </select>
        <select name="stage" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All stages</option>
            @foreach ($stages as $stage)
                <option value="{{ $stage }}" @selected(($filters['stage'] ?? '') === $stage)>{{ $stage }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str_replace('_', ' ', $status) }}</option>
            @endforeach
        </select>
        <button class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
            <i data-lucide="search" class="h-4 w-4"></i>
            Search
        </button>
        <a href="{{ route('startups.index') }}" class="inline-flex items-center justify-center gap-2 rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-100">
            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
            Reset
        </a>
    </form>

    <section class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="font-semibold">Filtered State Coverage</h2>
            <div class="mt-4 h-64">
                <canvas id="startupStateChart"></canvas>
            </div>
            @if ($stateLabels->isEmpty())
                <div class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-600">No state coverage for the current filter.</div>
            @endif
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="font-semibold">Filtered Sector Coverage</h2>
            <div class="mt-4 h-64">
                <canvas id="startupSectorChart"></canvas>
            </div>
            @if ($sectorLabels->isEmpty())
                <div class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-600">No sector coverage for the current filter.</div>
            @endif
        </div>
    </section>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Startup</th>
                        <th class="px-4 py-3">DPIIT</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Industry / Sector</th>
                        <th class="px-4 py-3">Stage</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Source</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($startups as $startup)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">{{ $startup->name }}</td>
                            <td class="px-4 py-3">{{ $startup->dpiit_number ?? '-' }}</td>
                            <td class="px-4 py-3">{{ collect([$startup->city, $startup->state])->filter()->implode(', ') ?: '-' }}</td>
                            <td class="px-4 py-3">{{ collect([$startup->industry, $startup->sector])->filter()->implode(' / ') ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $startup->stage ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">{{ str_replace('_', ' ', $startup->status) }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $startup->dataSource->name ?? 'Manual' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('startups.show', $startup) }}" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-slate-500">No startup records match the current filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $startups->links() }}
</div>
@endsection

@push('scripts')
<script>
window.addEventListener('load', () => {
    const stateLabels = @json($stateLabels);
    const stateValues = @json($stateValues);
    const sectorLabels = @json($sectorLabels);
    const sectorValues = @json($sectorValues);

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    };

    if (window.Chart && stateLabels.length) {
        new Chart(document.getElementById('startupStateChart'), {
            type: 'bar',
            data: { labels: stateLabels, datasets: [{ data: stateValues, backgroundColor: '#0f766e' }] },
            options
        });
    }

    if (window.Chart && sectorLabels.length) {
        new Chart(document.getElementById('startupSectorChart'), {
            type: 'bar',
            data: { labels: sectorLabels, datasets: [{ data: sectorValues, backgroundColor: '#4f46e5' }] },
            options
        });
    }
});
</script>
@endpush
