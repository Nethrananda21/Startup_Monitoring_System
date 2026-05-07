@extends('layouts.app')

@section('title', 'Innovation')

@section('content')
<div class="space-y-4">
    <form class="flex gap-2" method="GET">
        <input name="search" value="{{ $search }}" placeholder="Search title, organization, category" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        <button class="inline-flex items-center gap-2 rounded-md bg-slate-950 px-4 py-2 text-sm font-semibold text-white">
            <i data-lucide="search" class="h-4 w-4"></i>
            Search
        </button>
    </form>

    <div class="grid gap-4">
        @forelse ($items as $item)
            <article class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ $item->title }}</h2>
                        <div class="mt-1 text-sm text-slate-500">{{ collect([$item->category, $item->organization, $item->state])->filter()->implode(' · ') }}</div>
                    </div>
                    @if ($item->source_url)
                        <a href="{{ $item->source_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-100">
                            <i data-lucide="external-link" class="h-4 w-4"></i>
                            Source
                        </a>
                    @endif
                </div>
                @if ($item->summary)
                    <p class="mt-3 text-sm leading-6 text-slate-700">{{ $item->summary }}</p>
                @endif
            </article>
        @empty
            <div class="rounded-lg border border-slate-200 bg-white px-4 py-8 text-slate-500">No innovation records have been ingested.</div>
        @endforelse
    </div>

    {{ $items->links() }}
</div>
@endsection
