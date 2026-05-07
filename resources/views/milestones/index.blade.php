@extends('layouts.app')

@section('title', 'Milestones')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('milestones.store') }}" class="rounded-lg border border-slate-200 bg-white p-4">
        @csrf
        <div class="grid gap-4 md:grid-cols-6">
            <label class="block md:col-span-2">
                <span class="text-sm font-medium text-slate-700">Startup</span>
                <select name="startup_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select startup</option>
                    @foreach ($startups as $startup)
                        <option value="{{ $startup->id }}">{{ $startup->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block md:col-span-2">
                <span class="text-sm font-medium text-slate-700">Milestone</span>
                <input name="title" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </label>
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
        <div class="mt-4 grid gap-4 md:grid-cols-[1fr_auto]">
            <input name="owner_department" placeholder="Owner department" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <button class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Milestone
            </button>
        </div>
        @if ($errors->any())
            <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif
    </form>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Startup</th>
                    <th class="px-4 py-3">Milestone</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Department</th>
                    <th class="px-4 py-3">Due</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($milestones as $milestone)
                    <tr>
                        <td class="px-4 py-3">{{ $milestone->startup->name }}</td>
                        <td class="px-4 py-3 font-medium">{{ $milestone->title }}</td>
                        <td class="px-4 py-3">{{ $milestone->status }}</td>
                        <td class="px-4 py-3">{{ $milestone->owner_department ?? '—' }}</td>
                        <td class="px-4 py-3">{{ optional($milestone->due_date)->toFormattedDateString() ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-slate-500">No milestones recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-200 px-4 py-3">{{ $milestones->links() }}</div>
    </div>
</div>
@endsection
