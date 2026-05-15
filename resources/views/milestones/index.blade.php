@extends('layouts.app')

@section('title', 'Milestones')

@section('content')
<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Visible Milestones', 'value' => number_format($stats['total']), 'icon' => 'list-checks'],
            ['label' => 'Open', 'value' => number_format($stats['open']), 'icon' => 'circle-dot'],
            ['label' => 'Blocked', 'value' => number_format($stats['blocked']), 'icon' => 'octagon-alert'],
            ['label' => 'Due In 14 Days', 'value' => number_format($stats['due_soon']), 'icon' => 'calendar-clock'],
        ] as $stat)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</span>
                    <i data-lucide="{{ $stat['icon'] }}" class="h-4 w-4 text-slate-400"></i>
                </div>
                <div class="mt-3 text-3xl font-bold">{{ $stat['value'] }}</div>
            </div>
        @endforeach
    </section>

    <form class="grid gap-3 rounded-lg border border-slate-200 bg-white p-4 lg:grid-cols-[1.2fr_repeat(3,1fr)_auto_auto]" method="GET">
        <input name="search" value="{{ $filters['search'] }}" placeholder="Search milestone, notes, startup" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select name="startup_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All startups</option>
            @foreach ($startups as $startup)
                <option value="{{ $startup->id }}" @selected($filters['startup_id'] === $startup->id)>{{ $startup->name }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ str_replace('_', ' ', $status) }}</option>
            @endforeach
        </select>
        <select name="department" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All departments</option>
            @foreach ($departments as $department)
                <option value="{{ $department }}" @selected($filters['department'] === $department)>{{ $department }}</option>
            @endforeach
        </select>
        <button class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
            <i data-lucide="filter" class="h-4 w-4"></i>
            Filter
        </button>
        <a href="{{ route('milestones.index') }}" class="inline-flex items-center justify-center gap-2 rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-100">
            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
            Reset
        </a>
    </form>

    <section class="grid gap-6 xl:grid-cols-[1fr_420px]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h2 class="font-semibold">Milestone Register</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Startup</th>
                            <th class="px-4 py-3">Milestone</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Department</th>
                            <th class="px-4 py-3">Due</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($milestones as $milestone)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">{{ $milestone->startup->name }}</td>
                                <td class="px-4 py-3 font-medium">{{ $milestone->title }}</td>
                                <td class="px-4 py-3">{{ str_replace('_', ' ', $milestone->status) }}</td>
                                <td class="px-4 py-3">{{ $milestone->owner_department ?? '-' }}</td>
                                <td class="px-4 py-3">{{ optional($milestone->due_date)->toFormattedDateString() ?? '-' }}</td>
                                <td class="px-4 py-3 text-right"><a href="{{ route('milestones.show', $milestone) }}" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-slate-500">No milestone records match the current filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $milestones->links() }}</div>
        </div>

        <form method="POST" action="{{ route('milestones.store') }}" class="rounded-lg border border-slate-200 bg-white p-4">
            @csrf
            <h2 class="font-semibold">Record Milestone</h2>
            <div class="mt-4 space-y-4">
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Startup</span>
                    <select name="startup_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select startup</option>
                        @foreach ($startups as $startup)
                            <option value="{{ $startup->id }}">{{ $startup->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Milestone</span>
                    <input name="title" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </label>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Status</span>
                        <select name="status" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="pending">Pending</option>
                            <option value="in_progress">In progress</option>
                            <option value="blocked">Blocked</option>
                            <option value="completed">Completed</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Due</span>
                        <input name="due_date" type="date" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </label>
                </div>
                <input name="owner_department" placeholder="Owner department" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <textarea name="notes" placeholder="Notes" rows="3" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                <button class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Milestone
                </button>
            </div>
            @if ($errors->any())
                <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
        </form>
    </section>
</div>
@endsection
