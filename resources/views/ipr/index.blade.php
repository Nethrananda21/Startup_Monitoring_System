@extends('layouts.app')

@section('title', 'IPR Records')

@section('content')
<div class="space-y-4">
    <form class="grid gap-2 md:grid-cols-[1fr_220px_auto]" method="GET">
        <input name="search" value="{{ $search }}" placeholder="Search title, applicant, application number" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select name="type" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All IPR types</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <button class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
            <i data-lucide="filter" class="h-4 w-4"></i>
            Filter
        </button>
    </form>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Applicant</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Source</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($records as $record)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $record->title ?? $record->application_number ?? 'Untitled' }}</td>
                        <td class="px-4 py-3">{{ $record->ipr_type }}</td>
                        <td class="px-4 py-3">{{ $record->applicant ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $record->status ?? 'observed' }}</td>
                        <td class="px-4 py-3">{{ $record->dataSource->name ?? 'Manual' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-slate-500">No IPR records have been ingested.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $records->links() }}
</div>
@endsection
