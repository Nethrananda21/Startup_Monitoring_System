<?php

namespace App\Http\Controllers;

use App\Models\DataSource;
use App\Models\InnovationItem;
use App\Models\RawRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InnovationItemController extends Controller
{
    public function index(Request $request): View
    {
        $query = InnovationItem::query()->with('dataSource')->latest('last_seen_at');

        if ($category = $request->string('category')->trim()->value()) {
            $query->where('category', $category);
        }

        if ($organization = $request->string('organization')->trim()->value()) {
            $query->where('organization', $organization);
        }

        if ($source = $request->integer('source_id')) {
            $query->where('data_source_id', $source);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $filtered = clone $query;

        return view('innovation.index', [
            'items' => $query->paginate(20)->withQueryString(),
            'search' => $request->string('search')->value(),
            'categories' => InnovationItem::query()->select('category')->distinct()->orderBy('category')->pluck('category')->filter()->values(),
            'organizations' => InnovationItem::query()->select('organization')->distinct()->orderBy('organization')->pluck('organization')->filter()->values(),
            'sources' => DataSource::query()->whereIn('category', ['innovation', 'startup'])->orderBy('name')->get(),
            'selectedCategory' => $request->string('category')->value(),
            'selectedOrganization' => $request->string('organization')->value(),
            'selectedSource' => $request->integer('source_id') ?: null,
            'stats' => [
                'total' => (clone $filtered)->reorder()->count(),
                'categories' => (clone $filtered)->reorder()->whereNotNull('category')->distinct('category')->count('category'),
                'organizations' => (clone $filtered)->reorder()->whereNotNull('organization')->distinct('organization')->count('organization'),
                'fresh' => (clone $filtered)->reorder()->where('last_seen_at', '>=', now()->subDay())->count(),
            ],
            'categoryCounts' => (clone $filtered)
                ->reorder()
                ->selectRaw('category, count(*) as total')
                ->whereNotNull('category')
                ->groupBy('category')
                ->orderByDesc('total')
                ->limit(8)
                ->pluck('total', 'category'),
        ]);
    }

    public function show(InnovationItem $item): View
    {
        $item->load('dataSource');

        $rawRecords = RawRecord::query()
            ->with(['dataSource', 'ingestionRun'])
            ->where('record_type', 'innovation_item')
            ->where('data_source_id', $item->data_source_id)
            ->where('external_id', $item->external_id)
            ->latest('fetched_at')
            ->limit(5)
            ->get();

        $relatedItems = InnovationItem::query()
            ->with('dataSource')
            ->whereKeyNot($item->id)
            ->where(function ($query) use ($item): void {
                $query->when($item->category, fn ($builder) => $builder->orWhere('category', $item->category))
                    ->when($item->organization, fn ($builder) => $builder->orWhere('organization', $item->organization))
                    ->when($item->state, fn ($builder) => $builder->orWhere('state', $item->state));
            })
            ->latest('last_seen_at')
            ->limit(8)
            ->get();

        return view('innovation.show', [
            'item' => $item,
            'rawRecords' => $rawRecords,
            'relatedItems' => $relatedItems,
            'facts' => collect([
                'Title' => $item->title,
                'Category' => $item->category,
                'Organization' => $item->organization,
                'State' => $item->state,
                'Published' => $item->published_at?->toDayDateTimeString(),
                'Last seen' => $item->last_seen_at?->toDayDateTimeString(),
            ])->filter(fn ($value) => filled($value)),
            'sourceFacts' => collect([
                'Data source' => $item->dataSource?->name,
                'Source status' => $item->dataSource?->status,
                'Adapter' => $item->dataSource?->adapter,
                'Last source success' => $item->dataSource?->last_successful_fetch_at?->toDayDateTimeString(),
                'External ID' => $item->external_id,
            ])->filter(fn ($value) => filled($value)),
            'metadataRows' => collect($item->metadata ?? [])->sortKeys(),
        ]);
    }
}
