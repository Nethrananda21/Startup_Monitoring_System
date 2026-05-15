@extends('layouts.app')

@section('title', 'Grant Detail')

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
            <div>
                <span class="rounded-full bg-indigo-50 px-2 py-1 text-sm font-semibold text-indigo-700">{{ str_replace('_', ' ', $grant->status) }}</span>
                <h2 class="mt-3 text-2xl font-bold tracking-normal">{{ $grant->scheme_name }}</h2>
                <div class="mt-2 text-sm text-slate-600">
                    {{ collect([$grant->startup?->name ?? 'Unassigned startup', $grant->department, $grant->created_at?->toFormattedDateString()])->filter()->implode(' / ') }}
                </div>
            </div>
            @if ($grant->startup)
                <a href="{{ route('startups.show', $grant->startup) }}" class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    <i data-lucide="building-2" class="h-4 w-4"></i>
                    Startup dossier
                </a>
            @endif
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-[1fr_420px]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Grant Facts</h3></div>
            <dl class="grid gap-px bg-slate-200 text-sm md:grid-cols-2">
                @foreach ($facts as $label => $value)
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 break-words font-medium">{{ $formatValue($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Funding Lifecycle</h3>
            <div class="mt-4 space-y-3 text-sm">
                @foreach ([
                    ['label' => 'Proposed', 'active' => true, 'date' => $grant->created_at],
                    ['label' => 'Approved', 'active' => in_array($grant->status, ['approved', 'disbursed'], true), 'date' => $grant->approved_at],
                    ['label' => 'Disbursed', 'active' => $grant->status === 'disbursed', 'date' => $grant->disbursed_at],
                ] as $step)
                    <div class="flex items-start gap-3 rounded-md {{ $step['active'] ? 'bg-emerald-50' : 'bg-slate-50' }} p-3">
                        <i data-lucide="{{ $step['active'] ? 'circle-check-big' : 'circle' }}" class="mt-0.5 h-4 w-4 {{ $step['active'] ? 'text-emerald-700' : 'text-slate-400' }}"></i>
                        <div>
                            <div class="font-medium">{{ $step['label'] }}</div>
                            <div class="mt-1 text-slate-500">{{ optional($step['date'])->toFormattedDateString() ?? 'No date recorded' }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Startup Context</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-slate-500">Name</dt><dd class="font-medium">{{ $grant->startup?->name ?? 'Unassigned' }}</dd></div>
                <div><dt class="text-slate-500">DPIIT</dt><dd class="font-medium">{{ $grant->startup?->dpiit_number ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Sector</dt><dd class="font-medium">{{ $grant->startup?->sector ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">State</dt><dd class="font-medium">{{ $grant->startup?->state ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Source</dt><dd class="font-medium">{{ $grant->startup?->dataSource?->name ?? '-' }}</dd></div>
            </dl>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Notes</h3>
            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $grant->notes ?: 'No grant notes recorded.' }}</p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Audit Trail</h3>
            <div class="mt-4 space-y-3">
                @forelse ($auditEvents as $event)
                    <div class="rounded-md bg-slate-50 p-3 text-sm">
                        <div class="font-medium">{{ $event->event }}</div>
                        <div class="mt-1 text-slate-500">{{ optional($event->created_at)->toDayDateTimeString() ?? 'unknown time' }}</div>
                        @if ($event->ip_address)
                            <div class="mt-1 text-xs text-slate-500">{{ $event->ip_address }}</div>
                        @endif
                    </div>
                @empty
                    <div class="text-sm text-slate-500">No audit events have been recorded for this grant yet.</div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="rounded-lg border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Metadata</h3></div>
        <dl class="divide-y divide-slate-200 text-sm">
            @forelse ($metadataRows as $key => $value)
                <div class="grid grid-cols-[190px_1fr] gap-3 px-4 py-3">
                    <dt class="break-words text-slate-500">{{ str_replace('_', ' ', $key) }}</dt>
                    <dd class="break-words font-medium">{{ $formatValue($value) }}</dd>
                </div>
            @empty
                <div class="px-4 py-6 text-sm text-slate-500">No grant metadata available.</div>
            @endforelse
        </dl>
    </section>
</div>
@endsection
