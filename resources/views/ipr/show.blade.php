@extends('layouts.app')

@section('title', 'IPR Record')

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
                    <span class="rounded-full bg-slate-100 px-2 py-1 font-semibold text-slate-700">{{ $record->ipr_type }}</span>
                    <span class="rounded-full bg-indigo-50 px-2 py-1 font-semibold text-indigo-700">{{ $record->status ?? 'observed' }}</span>
                    @if ($record->jurisdiction)
                        <span class="rounded-full bg-emerald-50 px-2 py-1 font-semibold text-emerald-700">{{ $record->jurisdiction }}</span>
                    @endif
                </div>
                <h2 class="mt-3 text-2xl font-bold tracking-normal">{{ $record->title ?? $record->application_number ?? 'Untitled IPR record' }}</h2>
                <div class="mt-2 text-sm text-slate-600">{{ collect([$record->applicant, $record->application_number, optional($record->filing_date)->toFormattedDateString()])->filter()->implode(' / ') }}</div>
            </div>
            @if ($record->source_url)
                <a href="{{ $record->source_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    <i data-lucide="external-link" class="h-4 w-4"></i>
                    Source
                </a>
            @endif
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-[1fr_1fr]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">IPR Facts</h3></div>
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
            <h3 class="font-semibold">Related IPR Records</h3>
            <span class="text-sm text-slate-500">Same type, applicant, or status</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Applicant</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($relatedRecords as $related)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $related->title ?? $related->application_number ?? 'Untitled' }}</td>
                            <td class="px-4 py-3">{{ $related->ipr_type }}</td>
                            <td class="px-4 py-3">{{ $related->applicant ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $related->status ?? 'observed' }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('ipr.show', $related) }}" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-slate-500">No related IPR records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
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
                    <div class="px-4 py-6 text-sm text-slate-500">No raw record is linked to this IPR item yet.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
