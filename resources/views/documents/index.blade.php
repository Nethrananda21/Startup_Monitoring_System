@extends('layouts.app')

@section('title', 'Documents')

@section('content')
<div class="space-y-6">
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Visible Documents', 'value' => number_format($stats['total']), 'icon' => 'file-lock-2'],
            ['label' => 'Active', 'value' => number_format($stats['active']), 'icon' => 'shield-check'],
            ['label' => 'Linked To Startup', 'value' => number_format($stats['linked']), 'icon' => 'link'],
            ['label' => 'Storage Size', 'value' => number_format($stats['size_mb'], 2).' MB', 'icon' => 'hard-drive'],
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
        <input name="search" value="{{ $filters['search'] }}" placeholder="Search file, checksum, startup" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select name="startup_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All startups</option>
            @foreach ($startups as $startup)
                <option value="{{ $startup->id }}" @selected($filters['startup_id'] === $startup->id)>{{ $startup->name }}</option>
            @endforeach
        </select>
        <select name="document_type" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All types</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected($filters['document_type'] === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <button class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
            <i data-lucide="filter" class="h-4 w-4"></i>
            Filter
        </button>
        <a href="{{ route('documents.index') }}" class="inline-flex items-center justify-center gap-2 rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-100">
            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
            Reset
        </a>
    </form>

    <section class="grid gap-6 xl:grid-cols-[1fr_420px]">
        <div class="rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3"><h2 class="font-semibold">Secure Document Register</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Document</th>
                            <th class="px-4 py-3">Startup</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Version</th>
                            <th class="px-4 py-3">Checksum</th>
                            <th class="px-4 py-3">Uploaded</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($documents as $document)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium">{{ $document->original_name }}</td>
                                <td class="px-4 py-3">{{ $document->startup->name ?? 'Unassigned' }}</td>
                                <td class="px-4 py-3">{{ $document->document_type }}</td>
                                <td class="px-4 py-3">v{{ $document->version }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ \Illuminate\Support\Str::limit($document->checksum, 16, '') }}</td>
                                <td class="px-4 py-3">{{ $document->created_at->diffForHumans() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('documents.show', $document) }}" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-slate-500">No secure documents match the current filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $documents->links() }}</div>
        </div>

        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="rounded-lg border border-slate-200 bg-white p-4">
            @csrf
            <h2 class="font-semibold">Upload Secure Document</h2>
            <div class="mt-4 space-y-4">
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Startup</span>
                    <select name="startup_id" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Unassigned</option>
                        @foreach ($startups as $startup)
                            <option value="{{ $startup->id }}">{{ $startup->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">Type</span>
                    <input name="document_type" required placeholder="compliance" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-slate-700">File</span>
                    <input name="document" type="file" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </label>
                <button class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
                    <i data-lucide="upload" class="h-4 w-4"></i>
                    Upload
                </button>
            </div>
            @if ($errors->any())
                <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
        </form>
    </section>
</div>
@endsection
