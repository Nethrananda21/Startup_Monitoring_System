<div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
    <div class="border-b border-slate-200 px-4 py-3">
        <h2 class="font-semibold">Source Health</h2>
    </div>
    <div class="divide-y divide-slate-200">
        @forelse ($sources as $source)
            <div class="flex items-center justify-between gap-4 px-4 py-3">
                <div class="min-w-0">
                    <div class="truncate text-sm font-medium">{{ $source->name }}</div>
                    <div class="text-xs text-slate-500">{{ $source->category }} · {{ optional($source->last_successful_fetch_at)->diffForHumans() ?? 'never fetched' }}</div>
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $source->status === 'succeeded' ? 'bg-emerald-100 text-emerald-700' : ($source->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                    {{ str_replace('_', ' ', $source->status) }}
                </span>
            </div>
        @empty
            <div class="px-4 py-6 text-sm text-slate-500">No data sources configured.</div>
        @endforelse
    </div>
</div>
