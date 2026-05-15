@extends('layouts.app')

@section('title', 'Innovation')

@section('content')
<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Visible Items', 'value' => number_format($stats['total']), 'icon' => 'lightbulb'],
            ['label' => 'Categories', 'value' => number_format($stats['categories']), 'icon' => 'tags'],
            ['label' => 'Organizations', 'value' => number_format($stats['organizations']), 'icon' => 'building-2'],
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
        <input name="search" value="{{ $search }}" placeholder="Search title, organization, category" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select name="category" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
            @endforeach
        </select>
        <select name="organization" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All organizations</option>
            @foreach ($organizations as $organization)
                <option value="{{ $organization }}" @selected($selectedOrganization === $organization)>{{ $organization }}</option>
            @endforeach
        </select>
        <select name="source_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All sources</option>
            @foreach ($sources as $source)
                <option value="{{ $source->id }}" @selected($selectedSource === $source->id)>{{ $source->name }}</option>
            @endforeach
        </select>
        <button class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
            <i data-lucide="search" class="h-4 w-4"></i>
            Search
        </button>
        <a href="{{ route('innovation.index') }}" class="inline-flex items-center justify-center gap-2 rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-100">
            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
            Reset
        </a>
    </form>

    <section class="rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="font-semibold">Items By Category</h2>
        <div class="mt-4 h-64"><canvas id="innovationCategoryChart"></canvas></div>
        @if ($categoryCounts->isEmpty())
            <div class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-sm text-slate-600">No category distribution is available for this filter.</div>
        @endif
    </section>

    <div class="grid gap-4 xl:grid-cols-2">
        @forelse ($items as $item)
            <article class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ $item->title }}</h2>
                        <div class="mt-1 text-sm text-slate-500">{{ collect([$item->category, $item->organization, $item->state])->filter()->implode(' / ') }}</div>
                    </div>
                    <a href="{{ route('innovation.show', $item) }}" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-100">
                        Open
                    </a>
                </div>
                @if ($item->summary)
                    <p class="mt-3 line-clamp-4 text-sm leading-6 text-slate-700">{{ $item->summary }}</p>
                @endif
                <div class="mt-3 text-xs text-slate-500">{{ $item->dataSource->name ?? 'Manual' }} / {{ optional($item->last_seen_at)->diffForHumans() ?? 'not fetched' }}</div>
            </article>
        @empty
            <div class="rounded-lg border border-slate-200 bg-white px-4 py-8 text-slate-500">No innovation records match the current filter.</div>
        @endforelse
    </div>

    {{ $items->links() }}
</div>
@endsection

@push('scripts')
<script>
window.addEventListener('load', () => {
    const labels = @json($categoryCounts->keys()->values());
    const values = @json($categoryCounts->values());
    if (window.Chart && labels.length) {
        new Chart(document.getElementById('innovationCategoryChart'), {
            type: 'bar',
            data: { labels, datasets: [{ data: values, backgroundColor: '#0f766e' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
});
</script>
@endpush
