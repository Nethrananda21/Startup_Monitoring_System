@extends('layouts.app')

@section('title', 'Grants')

@section('content')
<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Visible Allocations', 'value' => number_format($stats['total']), 'icon' => 'landmark'],
            ['label' => 'Proposed', 'value' => number_format($stats['proposed']), 'icon' => 'hourglass'],
            ['label' => 'Approved Or Disbursed', 'value' => number_format($stats['approved']), 'icon' => 'circle-check-big'],
            ['label' => 'Allocated Value', 'value' => 'INR '.number_format((float) $stats['allocated'], 0), 'icon' => 'indian-rupee'],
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
        <input name="search" value="{{ $filters['search'] }}" placeholder="Search scheme, notes, startup" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select name="startup_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All startups</option>
            @foreach ($startups as $startup)
                <option value="{{ $startup->id }}" @selected($filters['startup_id'] === $startup->id)>{{ $startup->name }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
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
        <a href="{{ route('grants.index') }}" class="inline-flex items-center justify-center gap-2 rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-100">
            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
            Reset
        </a>
    </form>

    <section class="grid gap-6 xl:grid-cols-[1fr_420px]">
        <div class="space-y-6">
            <div class="rounded-lg border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                    <h2 class="font-semibold">Grant Allocation Register</h2>
                    <span class="text-sm text-slate-500">No fabricated grants are inserted</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Startup</th>
                                <th class="px-4 py-3">Scheme</th>
                                <th class="px-4 py-3">Amount</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Department</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($grants as $grant)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">{{ $grant->startup->name ?? 'Unassigned' }}</td>
                                    <td class="px-4 py-3 font-medium">{{ $grant->scheme_name }}</td>
                                    <td class="px-4 py-3">{{ $grant->currency }} {{ number_format((float) $grant->amount, 0) }}</td>
                                    <td class="px-4 py-3">
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">{{ str_replace('_', ' ', $grant->status) }}</span>
                                    </td>
                                    <td class="px-4 py-3">{{ $grant->department ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('grants.show', $grant) }}" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">Open</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-slate-500">
                                        No grant allocations match the current filter. Use the form to record actual scheme allocations when an official approval exists.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 px-4 py-3">{{ $grants->links() }}</div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Status Mix</h2>
                    <span class="text-sm text-slate-500">{{ number_format($statusCounts->sum()) }} visible records</span>
                </div>
                <div class="mt-4 h-64">
                    <canvas id="grantStatusChart"></canvas>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('grants.store') }}" class="rounded-lg border border-slate-200 bg-white p-4">
            @csrf
            <h2 class="font-semibold">Record Real Grant Allocation</h2>
            <div class="mt-4 space-y-4">
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Startup</span>
                    <select name="startup_id" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Unassigned</option>
                        @foreach ($startups as $startup)
                            <option value="{{ $startup->id }}" @selected(old('startup_id') == $startup->id)>{{ $startup->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Scheme</span>
                    <input name="scheme_name" value="{{ old('scheme_name') }}" required placeholder="Seed Fund Scheme" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </label>
                <div class="grid grid-cols-[110px_1fr] gap-3">
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Currency</span>
                        <input name="currency" value="{{ old('currency', 'INR') }}" maxlength="3" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Amount</span>
                        <input name="amount" value="{{ old('amount') }}" type="number" min="0" step="0.01" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </label>
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Status</span>
                        <select name="status" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(old('status', 'proposed') === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Department</span>
                        <input name="department" value="{{ old('department') }}" placeholder="DPIIT" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </label>
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Approved at</span>
                        <input name="approved_at" value="{{ old('approved_at') }}" type="date" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Disbursed at</span>
                        <input name="disbursed_at" value="{{ old('disbursed_at') }}" type="date" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </label>
                </div>
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Notes</span>
                    <textarea name="notes" rows="4" placeholder="Approval memo reference, tranche notes, utilization follow-up" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
                </label>
                <button class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Grant
                </button>
            </div>
            @if ($errors->any())
                <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
    window.addEventListener('load', () => {
        const element = document.getElementById('grantStatusChart');
        if (!element || !window.Chart) {
            return;
        }

        const labels = @json($statusCounts->keys()->values());
        const values = @json($statusCounts->values());

        new Chart(element, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Grant allocations',
                    data: values,
                    backgroundColor: '#0f172a',
                    borderRadius: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
                plugins: {
                    legend: { display: false },
                },
            },
        });
    });
</script>
@endpush
