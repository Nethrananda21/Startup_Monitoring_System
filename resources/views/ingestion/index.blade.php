@extends('layouts.app')

@section('title', 'Ingestion')

@section('content')
<div class="space-y-6">
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($sources as $source)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ $source->name }}</h2>
                        <div class="mt-1 text-sm text-slate-500">{{ $source->category }} · {{ $source->adapter }}</div>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $source->status === 'succeeded' ? 'bg-emerald-100 text-emerald-700' : ($source->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">{{ $source->status }}</span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <div class="text-slate-500">Runs</div>
                        <div class="font-semibold">{{ number_format($source->ingestion_runs_count) }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Records</div>
                        <div class="font-semibold">{{ number_format($source->last_record_count ?? 0) }}</div>
                    </div>
                </div>
                @if ($source->last_error)
                    <div class="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">{{ $source->last_error }}</div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Source</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Stored</th>
                    <th class="px-4 py-3">Started</th>
                    <th class="px-4 py-3">Finished</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($runs as $run)
                    <tr>
                        <td class="px-4 py-3">{{ $run->dataSource->name }}</td>
                        <td class="px-4 py-3">{{ $run->status }}</td>
                        <td class="px-4 py-3">{{ number_format($run->items_stored) }}</td>
                        <td class="px-4 py-3">{{ optional($run->started_at)->toDayDateTimeString() }}</td>
                        <td class="px-4 py-3">{{ optional($run->finished_at)->toDayDateTimeString() ?? 'running' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-slate-500">No ingestion runs recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-200 px-4 py-3">{{ $runs->links() }}</div>
    </div>
</div>
@endsection
