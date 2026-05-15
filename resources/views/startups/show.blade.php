@extends('layouts.app')

@section('title', $startup->name)

@section('content')
@php
    $formatValue = function (mixed $value): string {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            $flat = collect($value)->filter(fn ($item) => filled($item) && ! is_array($item))->values();

            return $flat->isNotEmpty()
                ? $flat->implode(', ')
                : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        return filled($value) || $value === 0 ? (string) $value : '-';
    };
@endphp

<div class="space-y-6">
    <section class="rounded-lg border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-4xl">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="rounded-full bg-slate-100 px-2 py-1 font-semibold text-slate-700">{{ $startup->dpiit_number ?? 'No DPIIT number' }}</span>
                    <span class="rounded-full bg-emerald-50 px-2 py-1 font-semibold text-emerald-700">{{ str_replace('_', ' ', $startup->status) }}</span>
                    @if ($startup->stage)
                        <span class="rounded-full bg-indigo-50 px-2 py-1 font-semibold text-indigo-700">{{ $startup->stage }}</span>
                    @endif
                </div>
                <h2 class="mt-3 text-2xl font-bold tracking-normal">{{ $startup->name }}</h2>
                <div class="mt-2 text-sm text-slate-600">{{ collect([$startup->city, $startup->state, $startup->sector, $startup->industry])->filter()->implode(' / ') }}</div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('startups.index', ['state' => $startup->state]) }}" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-100">
                    <i data-lucide="map-pin" class="h-4 w-4"></i>
                    State peers
                </a>
                <a href="{{ route('startups.index', ['sector' => $startup->sector]) }}" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-100">
                    <i data-lucide="layers-3" class="h-4 w-4"></i>
                    Sector peers
                </a>
                @if ($startup->source_url)
                    <a href="{{ $startup->source_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
                        <i data-lucide="external-link" class="h-4 w-4"></i>
                        Source profile
                    </a>
                @endif
            </div>
        </div>
    </section>

    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Same State', 'value' => $sourceStats['same_state'], 'icon' => 'map'],
            ['label' => 'Same Sector', 'value' => $sourceStats['same_sector'], 'icon' => 'network'],
            ['label' => 'Same Industry', 'value' => $sourceStats['same_industry'], 'icon' => 'factory'],
            ['label' => 'Source Profiles', 'value' => $sourceStats['source_startups'], 'icon' => 'database'],
        ] as $stat)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</span>
                    <i data-lucide="{{ $stat['icon'] }}" class="h-4 w-4 text-slate-400"></i>
                </div>
                <div class="mt-3 text-3xl font-bold">{{ is_null($stat['value']) ? '-' : number_format($stat['value']) }}</div>
            </div>
        @endforeach
    </section>

    <section class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Profile Facts</h3>
            </div>
            <dl class="grid gap-px bg-slate-200 text-sm md:grid-cols-2">
                @foreach ($profileFacts as $label => $value)
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 font-medium">{{ $formatValue($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Recognition And Compliance</h3>
            </div>
            <dl class="divide-y divide-slate-200 text-sm">
                @foreach ($complianceFacts as $label => $value)
                    <div class="grid grid-cols-[160px_1fr] gap-3 px-4 py-3">
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="font-medium">{{ $formatValue($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-[0.85fr_1.15fr]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Timeline</h3>
            </div>
            <div class="divide-y divide-slate-200">
                @foreach ($timelineFacts as $label => $value)
                    <div class="px-4 py-3">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</div>
                        <div class="mt-1 font-medium">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Source Trace</h3>
            </div>
            <dl class="grid gap-px bg-slate-200 text-sm md:grid-cols-2">
                <div class="bg-white px-4 py-3">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Data source</dt>
                    <dd class="mt-1 font-medium">{{ $startup->dataSource->name ?? 'Manual' }}</dd>
                </div>
                <div class="bg-white px-4 py-3">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Source status</dt>
                    <dd class="mt-1 font-medium">{{ $startup->dataSource->status ?? '-' }}</dd>
                </div>
                <div class="bg-white px-4 py-3">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Adapter</dt>
                    <dd class="mt-1 font-medium">{{ $startup->dataSource->adapter ?? '-' }}</dd>
                </div>
                <div class="bg-white px-4 py-3">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Raw records</dt>
                    <dd class="mt-1 font-medium">{{ number_format($rawRecords->count()) }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Milestones</h3>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse ($startup->milestones as $milestone)
                    <div class="px-4 py-3">
                        <div class="font-medium">{{ $milestone->title }}</div>
                        <div class="text-sm text-slate-500">{{ $milestone->status }} / {{ optional($milestone->due_date)->toFormattedDateString() ?? 'no due date' }}</div>
                    </div>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No milestones recorded.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Startup Metrics</h3>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse ($startup->metrics as $metric)
                    <div class="px-4 py-3">
                        <div class="font-medium">{{ $metric->metric_label }}</div>
                        <div class="text-sm text-slate-500">{{ number_format((float) $metric->metric_value) }} {{ $metric->unit }}</div>
                    </div>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No startup-specific metrics recorded.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Documents</h3>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse ($startup->documents as $document)
                    <a href="{{ route('documents.download', $document) }}" class="block px-4 py-3 hover:bg-slate-50">
                        <div class="font-medium">{{ $document->original_name }}</div>
                        <div class="text-sm text-slate-500">{{ $document->document_type }} / v{{ $document->version }}</div>
                    </a>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No documents uploaded.</div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="rounded-lg border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
            <h3 class="font-semibold">Related Startups</h3>
            <span class="text-sm text-slate-500">Same state, industry, or sector</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Startup</th>
                        <th class="px-4 py-3">DPIIT</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Sector</th>
                        <th class="px-4 py-3">Stage</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($relatedStartups as $related)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $related->name }}</td>
                            <td class="px-4 py-3">{{ $related->dpiit_number ?? '-' }}</td>
                            <td class="px-4 py-3">{{ collect([$related->city, $related->state])->filter()->implode(', ') ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $related->sector ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $related->stage ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('startups.show', $related) }}" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-slate-500">No related startup records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Normalized Metadata</h3>
            </div>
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
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="font-semibold">Raw Ingestion Payload</h3>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse ($rawRecords as $record)
                    <details class="group px-4 py-3" {{ $loop->first ? 'open' : '' }}>
                        <summary class="flex cursor-pointer items-center justify-between gap-3 text-sm font-medium">
                            <span>{{ $record->record_type }} / {{ optional($record->fetched_at)->toDayDateTimeString() ?? 'unknown fetch time' }}</span>
                            <span class="text-xs text-slate-500">Run #{{ $record->ingestion_run_id }}</span>
                        </summary>
                        <pre class="mt-3 max-h-96 overflow-auto rounded-md bg-slate-950 p-3 text-xs leading-relaxed text-slate-100">{{ json_encode($record->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </details>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No raw record is linked to this startup yet.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
