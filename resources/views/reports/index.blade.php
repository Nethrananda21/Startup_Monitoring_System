@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-4">
        @foreach ([
            ['label' => 'Sources', 'value' => $sourceCount],
            ['label' => 'Startups', 'value' => $startupCount],
            ['label' => 'IPR Records', 'value' => $iprCount],
            ['label' => 'Innovation Items', 'value' => $innovationCount],
        ] as $stat)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</div>
                <div class="mt-2 text-3xl font-bold">{{ number_format($stat['value']) }}</div>
            </div>
        @endforeach
    </section>

    <section class="rounded-lg border border-slate-200 bg-white p-4">
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('reports.csv') }}" class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
                <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                Export CSV
            </a>
            <a href="{{ route('reports.pdf') }}" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-100">
                <i data-lucide="file-text" class="h-4 w-4"></i>
                Export PDF
            </a>
        </div>
    </section>
</div>
@endsection
