@extends('layouts.app')

@section('title', $startup->name)

@section('content')
<div class="space-y-6">
    <section class="rounded-lg border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="text-sm font-medium text-slate-500">{{ $startup->dpiit_number ?? $startup->external_id }}</div>
                <h2 class="mt-1 text-2xl font-bold">{{ $startup->name }}</h2>
                <div class="mt-2 text-sm text-slate-600">{{ collect([$startup->state, $startup->district, $startup->sector, $startup->industry])->filter()->implode(' · ') }}</div>
            </div>
            @if ($startup->source_url)
                <a href="{{ $startup->source_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-100">
                    <i data-lucide="external-link" class="h-4 w-4"></i>
                    Source
                </a>
            @endif
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-3">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Milestones</h3>
            <div class="mt-3 space-y-3">
                @forelse ($startup->milestones as $milestone)
                    <div class="rounded-md bg-slate-50 p-3">
                        <div class="font-medium">{{ $milestone->title }}</div>
                        <div class="text-sm text-slate-500">{{ $milestone->status }} · {{ optional($milestone->due_date)->toFormattedDateString() ?? 'no due date' }}</div>
                    </div>
                @empty
                    <div class="text-sm text-slate-500">No milestones recorded.</div>
                @endforelse
            </div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Metrics</h3>
            <div class="mt-3 space-y-3">
                @forelse ($startup->metrics as $metric)
                    <div class="rounded-md bg-slate-50 p-3">
                        <div class="font-medium">{{ $metric->metric_label }}</div>
                        <div class="text-sm text-slate-500">{{ number_format((float) $metric->metric_value) }} {{ $metric->unit }}</div>
                    </div>
                @empty
                    <div class="text-sm text-slate-500">No metrics recorded.</div>
                @endforelse
            </div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <h3 class="font-semibold">Documents</h3>
            <div class="mt-3 space-y-3">
                @forelse ($startup->documents as $document)
                    <a href="{{ route('documents.download', $document) }}" class="block rounded-md bg-slate-50 p-3 hover:bg-slate-100">
                        <div class="font-medium">{{ $document->original_name }}</div>
                        <div class="text-sm text-slate-500">{{ $document->document_type }} · v{{ $document->version }}</div>
                    </a>
                @empty
                    <div class="text-sm text-slate-500">No documents uploaded.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
