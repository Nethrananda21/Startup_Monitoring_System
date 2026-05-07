@extends('layouts.app')

@section('title', 'Grants')

@section('content')
<div class="space-y-4">
    <div class="rounded-lg border border-slate-200 bg-white p-4">
        <div class="text-sm font-medium text-slate-500">Approved or disbursed</div>
        <div class="mt-2 text-3xl font-bold">₹{{ number_format((float) $totalApproved, 0) }}</div>
    </div>

    <form method="POST" action="{{ route('grants.store') }}" class="rounded-lg border border-slate-200 bg-white p-4">
        @csrf
        <div class="grid gap-4 md:grid-cols-6">
            <label class="block md:col-span-2">
                <span class="text-sm font-medium text-slate-700">Startup</span>
                <select name="startup_id" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Unassigned</option>
                    @foreach ($startups as $startup)
                        <option value="{{ $startup->id }}">{{ $startup->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block md:col-span-2">
                <span class="text-sm font-medium text-slate-700">Scheme</span>
                <input name="scheme_name" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Amount</span>
                <input name="amount" type="number" min="0" step="0.01" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Status</span>
                <select name="status" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="proposed">Proposed</option>
                    <option value="approved">Approved</option>
                    <option value="disbursed">Disbursed</option>
                    <option value="rejected">Rejected</option>
                </select>
            </label>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-[120px_1fr_auto]">
            <input name="currency" value="INR" maxlength="3" required class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <input name="department" placeholder="Department" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <button class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Grant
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
                    <th class="px-4 py-3">Scheme</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Department</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($grants as $grant)
                    <tr>
                        <td class="px-4 py-3">{{ $grant->startup->name ?? 'Unassigned' }}</td>
                        <td class="px-4 py-3 font-medium">{{ $grant->scheme_name }}</td>
                        <td class="px-4 py-3">{{ $grant->currency }} {{ number_format((float) $grant->amount, 0) }}</td>
                        <td class="px-4 py-3">{{ $grant->status }}</td>
                        <td class="px-4 py-3">{{ $grant->department ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-slate-500">No grant allocations recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-200 px-4 py-3">{{ $grants->links() }}</div>
    </div>
</div>
@endsection
