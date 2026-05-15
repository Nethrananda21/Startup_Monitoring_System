@extends('layouts.app')

@section('title', 'Milestone Detail')

@section('content')
<div class="space-y-6">
    <section class="rounded-lg border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="rounded-full bg-indigo-50 px-2 py-1 text-sm font-semibold text-indigo-700">{{ str_replace('_', ' ', $milestone->status) }}</span>
                <h2 class="mt-3 text-2xl font-bold tracking-normal">{{ $milestone->title }}</h2>
                <div class="mt-2 text-sm text-slate-600">{{ collect([$milestone->startup?->name, $milestone->owner_department, optional($milestone->due_date)->toFormattedDateString()])->filter()->implode(' / ') }}</div>
            </div>
            @if ($milestone->startup)
                <a href="{{ route('startups.show', $milestone->startup) }}" class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    <i data-lucide="building-2" class="h-4 w-4"></i>
                    Startup dossier
                </a>
            @endif
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-[1fr_1fr]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h3 class="font-semibold">Milestone Facts</h3></div>
            <dl class="grid gap-px bg-slate-200 text-sm md:grid-cols-2">
                @foreach ($facts as $label => $value)
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 font-medium">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Notes</h3>
            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $milestone->notes ?: 'No notes recorded.' }}</p>
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Startup Context</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-slate-500">DPIIT</dt><dd class="font-medium">{{ $milestone->startup?->dpiit_number ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Sector</dt><dd class="font-medium">{{ $milestone->startup?->sector ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">State</dt><dd class="font-medium">{{ $milestone->startup?->state ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Source</dt><dd class="font-medium">{{ $milestone->startup?->dataSource?->name ?? '-' }}</dd></div>
            </dl>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Linked Metrics</h3>
            <div class="mt-3 space-y-3">
                @forelse ($milestone->startup?->metrics ?? [] as $metric)
                    <div class="rounded-md bg-slate-50 p-3">
                        <div class="font-medium">{{ $metric->metric_label }}</div>
                        <div class="text-sm text-slate-500">{{ number_format((float) $metric->metric_value) }} {{ $metric->unit }}</div>
                    </div>
                @empty
                    <div class="text-sm text-slate-500">No linked metrics recorded.</div>
                @endforelse
            </div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Linked Documents</h3>
            <div class="mt-3 space-y-3">
                @forelse ($milestone->startup?->documents ?? [] as $document)
                    <a href="{{ route('documents.show', $document) }}" class="block rounded-md bg-slate-50 p-3 hover:bg-slate-100">
                        <div class="font-medium">{{ $document->original_name }}</div>
                        <div class="text-sm text-slate-500">{{ $document->document_type }} / v{{ $document->version }}</div>
                    </a>
                @empty
                    <div class="text-sm text-slate-500">No linked documents uploaded.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
