@extends('layouts.app')

@section('title', 'Documents')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="rounded-lg border border-slate-200 bg-white p-4">
        @csrf
        <div class="grid gap-4 md:grid-cols-4">
            <label class="block md:col-span-1">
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
            <label class="block md:col-span-1">
                <span class="text-sm font-medium text-slate-700">File</span>
                <input name="document" type="file" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </label>
            <div class="flex items-end">
                <button class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
                    <i data-lucide="upload" class="h-4 w-4"></i>
                    Upload
                </button>
            </div>
        </div>
        @if ($errors->any())
            <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif
    </form>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Document</th>
                    <th class="px-4 py-3">Startup</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Version</th>
                    <th class="px-4 py-3">Uploaded</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($documents as $document)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $document->original_name }}</td>
                        <td class="px-4 py-3">{{ $document->startup->name ?? 'Unassigned' }}</td>
                        <td class="px-4 py-3">{{ $document->document_type }}</td>
                        <td class="px-4 py-3">v{{ $document->version }}</td>
                        <td class="px-4 py-3">{{ $document->created_at->diffForHumans() }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('documents.download', $document) }}" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-100">
                                <i data-lucide="download" class="h-4 w-4"></i>
                                Download
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-slate-500">No documents uploaded.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-200 px-4 py-3">{{ $documents->links() }}</div>
    </div>
</div>
@endsection
