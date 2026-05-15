@extends('layouts.app')

@section('title', 'Innovation Item')

@section('content')
@php
    $formatValue = function (mixed $value): string {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            $flat = collect($value)->filter(fn ($item) => filled($item) && ! is_array($item))->values();
            return $flat->isNotEmpty() ? $flat->implode(', ') : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }
        return filled($value) || $value === 0 ? (string) $value : '-';
    };
@endphp

<div class="space-y-6">
    <section class="rounded-lg border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-4xl">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    @if ($item->category)
                        <span class="rounded-full bg-slate-100 px-2 py-1 font-semibold text-slate-700">{{ $item->category }}</span>
                    @endif
                    @if ($item->organization)
                        <span class="rounded-full bg-indigo-50 px-2 py-1 font-semibold text-indigo-700">{{ $item->organization }}</span>
                    @endif
                </div>
                <h2 class="mt-3 text-2xl font-bold tracking-normal">{{ $item->title }}</h2>
                <div class="mt-2 text-sm text-slate-600">{{ collect([$item->state, optional($item->published_at)->toFormattedDateString(), optional($item->last_seen_at)->diffForHumans()])->filter()->implode(' / ') }}</div>
            </div>
            @if ($item->source_url)
                <a href="{{ $item->source_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    <i data-lucide="external-link" class="h-4 w-4"></i>
                    Source
                </a>
            @endif
        </div>
    </section>

    @if ($item->summary)
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h3 class="font-semibold">Summary</h3>
            <p class="mt-3 text-sm leading-6 text-slate-700">{{ $item->summary }}</p>
        </section>
    @endif

    <section class="grid gap-6 xl:grid-cols-[1fr_1fr]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Innovation Facts</h3></div>
            <dl class="grid gap-px bg-slate-200 text-sm md:grid-cols-2">
                @foreach ($facts as $label => $value)
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 font-medium">{{ $formatValue($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Source Trace</h3></div>
            <dl class="grid gap-px bg-slate-200 text-sm md:grid-cols-2">
                @foreach ($sourceFacts as $label => $value)
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 font-medium">{{ $formatValue($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="rounded-lg border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
            <h3 class="font-semibold">Related Innovation Items</h3>
            <span class="text-sm text-slate-500">Same category, organization, or state</span>
        </div>
        <div class="grid gap-px bg-slate-200 md:grid-cols-2">
            @forelse ($relatedItems as $related)
                <a href="{{ route('innovation.show', $related) }}" class="bg-white p-4 hover:bg-slate-50">
                    <div class="font-medium">{{ $related->title }}</div>
                    <div class="mt-1 text-sm text-slate-500">{{ collect([$related->category, $related->organization, $related->state])->filter()->implode(' / ') }}</div>
                </a>
            @empty
                <div class="bg-white px-4 py-6 text-sm text-slate-500">No related innovation items yet.</div>
            @endforelse
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Normalized Metadata</h3></div>
            <dl class="divide-y divide-slate-200 text-sm">
                @forelse ($metadataRows as $key => $value)
                    <div class="grid grid-cols-[190px_1fr] gap-3 px-4 py-3">
                        <dt class="break-words text-slate-500">{{ str_replace('_', ' ', $key) }}</dt>
                        <dd class="break-words font-medium">{{ $formatValue($value) }}</dd>
                    </div>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No normalized metadata available.</div>
                @endforelse
            </dl>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Raw Ingestion Payload</h3></div>
            <div class="divide-y divide-slate-200">
                @forelse ($rawRecords as $raw)
                    <details class="px-4 py-3" {{ $loop->first ? 'open' : '' }}>
                        <summary class="flex cursor-pointer items-center justify-between gap-3 text-sm font-medium">
                            <span>{{ optional($raw->fetched_at)->toDayDateTimeString() ?? 'unknown fetch time' }}</span>
                            <span class="text-xs text-slate-500">Run #{{ $raw->ingestion_run_id }}</span>
                        </summary>
                        <pre class="mt-3 max-h-96 overflow-auto rounded-md bg-slate-950 p-3 text-xs leading-relaxed text-slate-100">{{ json_encode($raw->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </details>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No raw record is linked to this innovation item yet.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
