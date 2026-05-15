@extends('layouts.app')

@section('title', 'IPR Records')

@section('content')
<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Visible IPR Records', 'value' => number_format($stats['total']), 'icon' => 'badge-check'],
            ['label' => 'IPR Types', 'value' => number_format($stats['types']), 'icon' => 'tags'],
            ['label' => 'Sources', 'value' => number_format($stats['sources']), 'icon' => 'database'],
            ['label' => 'Fetched Today', 'value' => number_format($stats['fresh']), 'icon' => 'activity'],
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

    <form class="grid gap-3 rounded-lg border border-slate-200 bg-white p-4 lg:grid-cols-[1.4fr_repeat(3,1fr)_auto_auto]" method="GET">
        <input name="search" value="{{ $search }}" placeholder="Search title, applicant, application number" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select name="type" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All IPR types</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <select name="source_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All sources</option>
            @foreach ($sources as $source)
                <option value="{{ $source->id }}" @selected($selectedSource === $source->id)>{{ $source->name }}</option>
            @endforeach
        </select>
        <button class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
            <i data-lucide="filter" class="h-4 w-4"></i>
            Filter
        </button>
        <a href="{{ route('ipr.index') }}" class="inline-flex items-center justify-center gap-2 rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-100">
            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
            Reset
        </a>
    </form>

    <section class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="font-semibold">Records By Type</h2>
            <div class="mt-4 h-56"><canvas id="iprTypeChart"></canvas></div>
            @if ($typeCounts->isEmpty())
                <div class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-600">No type distribution is available for this filter.</div>
            @endif
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="font-semibold">Records By Status</h2>
            <div class="mt-4 h-56"><canvas id="iprStatusChart"></canvas></div>
            @if ($statusCounts->isEmpty())
                <div class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-600">No status distribution is available for this filter.</div>
            @endif
        </div>
    </section>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Applicant</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Source</th>
                        <th class="px-4 py-3">Fetched</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($records as $record)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">{{ $record->title ?? $record->application_number ?? 'Untitled' }}</td>
                            <td class="px-4 py-3">{{ $record->ipr_type }}</td>
                            <td class="px-4 py-3">{{ $record->applicant ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $record->status ?? 'observed' }}</td>
                            <td class="px-4 py-3">{{ $record->dataSource->name ?? 'Manual' }}</td>
                            <td class="px-4 py-3">{{ optional($record->last_seen_at)->diffForHumans() ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('ipr.show', $record) }}" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-slate-500">No IPR records match the current filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $records->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.addEventListener('load', () => {
    const typeLabels = @json($typeCounts->keys()->values());
    const typeValues = @json($typeCounts->values());
    const statusLabels = @json($statusCounts->keys()->values());
    const statusValues = @json($statusCounts->values());
    const options = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } };
    if (window.Chart && typeLabels.length) {
        new Chart(document.getElementById('iprTypeChart'), { type: 'bar', data: { labels: typeLabels, datasets: [{ data: typeValues, backgroundColor: '#0f766e' }] }, options });
    }
    if (window.Chart && statusLabels.length) {
        new Chart(document.getElementById('iprStatusChart'), { type: 'bar', data: { labels: statusLabels, datasets: [{ data: statusValues, backgroundColor: '#4f46e5' }] }, options });
    }
});
</script>
@endpush
