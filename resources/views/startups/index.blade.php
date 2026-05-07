@extends('layouts.app')

@section('title', 'Startups')

@section('content')
<div class="space-y-4">
    <form class="flex gap-2" method="GET">
        <input name="search" value="{{ $search }}" placeholder="Search startups, DPIIT, sector, state" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        <button class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
            <i data-lucide="search" class="h-4 w-4"></i>
            Search
        </button>
    </form>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">State</th>
                    <th class="px-4 py-3">Sector</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Source</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($startups as $startup)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $startup->name }}</td>
                        <td class="px-4 py-3">{{ $startup->state ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $startup->sector ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $startup->status }}</td>
                        <td class="px-4 py-3">{{ $startup->dataSource->name ?? 'Manual' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('startups.show', $startup) }}" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-slate-500">No startup records have been ingested.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $startups->links() }}
</div>
@endsection
