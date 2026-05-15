@extends('layouts.app')

@section('title', 'Document Detail')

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
                    <span class="rounded-full bg-slate-100 px-2 py-1 font-semibold text-slate-700">{{ $document->document_type }}</span>
                    <span class="rounded-full bg-indigo-50 px-2 py-1 font-semibold text-indigo-700">{{ $document->status }}</span>
                    <span class="rounded-full {{ $exists ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }} px-2 py-1 font-semibold">
                        {{ $exists ? 'file present' : 'file missing' }}
                    </span>
                </div>
                <h2 class="mt-3 break-words text-2xl font-bold tracking-normal">{{ $document->original_name }}</h2>
                <div class="mt-2 text-sm text-slate-600">
                    {{ collect([$document->startup?->name ?? 'Unassigned startup', 'v'.$document->version, $document->created_at?->toFormattedDateString()])->filter()->implode(' / ') }}
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($document->startup)
                    <a href="{{ route('startups.show', $document->startup) }}" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-100">
                        <i data-lucide="building-2" class="h-4 w-4"></i>
                        Startup dossier
                    </a>
                @endif
                @if ($exists)
                    <a href="{{ route('documents.download', $document) }}" class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
                        <i data-lucide="download" class="h-4 w-4"></i>
                        Download
                    </a>
                @endif
            </div>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-[1fr_420px]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Document Facts</h3></div>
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
            <h3 class="font-semibold">Integrity Check</h3>
            <div class="mt-4 space-y-4 text-sm">
                <div class="rounded-md bg-slate-50 p-3">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">SHA-256 checksum</div>
                    <div class="mt-1 break-all font-mono text-xs text-slate-800">{{ $document->checksum }}</div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-md bg-slate-50 p-3">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Private disk</div>
                        <div class="mt-1 font-medium">{{ $document->storage_disk }}</div>
                    </div>
                    <div class="rounded-md bg-slate-50 p-3">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Size</div>
                        <div class="mt-1 font-medium">{{ number_format((float) $document->size_bytes / 1024, 1) }} KB</div>
                    </div>
                </div>
                <p class="text-slate-600">Downloads are routed through the authenticated controller and each download writes an audit event.</p>
            </div>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Startup Context</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-slate-500">Name</dt><dd class="font-medium">{{ $document->startup?->name ?? 'Unassigned' }}</dd></div>
                <div><dt class="text-slate-500">DPIIT</dt><dd class="font-medium">{{ $document->startup?->dpiit_number ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Sector</dt><dd class="font-medium">{{ $document->startup?->sector ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">State</dt><dd class="font-medium">{{ $document->startup?->state ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Source</dt><dd class="font-medium">{{ $document->startup?->dataSource?->name ?? '-' }}</dd></div>
            </dl>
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
                    <div class="text-sm text-slate-500">No audit events have been recorded for this document yet.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Metadata</h3></div>
            <dl class="divide-y divide-slate-200 text-sm">
                @forelse ($metadataRows as $key => $value)
                    <div class="px-4 py-3">
                        <dt class="break-words text-xs font-semibold uppercase tracking-wide text-slate-500">{{ str_replace('_', ' ', $key) }}</dt>
                        <dd class="mt-1 break-words font-medium">{{ $formatValue($value) }}</dd>
                    </div>
                @empty
                    <div class="px-4 py-6 text-sm text-slate-500">No document metadata available.</div>
                @endforelse
            </dl>
        </div>
    </section>
</div>
@endsection
