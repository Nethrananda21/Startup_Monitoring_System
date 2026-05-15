<?php

namespace App\Http\Controllers;

use App\Models\RawRecord;
use App\Models\Startup;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StartupController extends Controller
{
    public function index(Request $request): View
    {
        $query = Startup::query()->with('dataSource')->latest('last_seen_at');

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('dpiit_number', 'like', "%{$search}%")
                    ->orWhere('sector', 'like', "%{$search}%")
                    ->orWhere('industry', 'like', "%{$search}%")
                    ->orWhere('state', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        foreach (['state', 'sector', 'status', 'stage'] as $filter) {
            if ($value = $request->string($filter)->trim()->value()) {
                $query->where($filter, $value);
            }
        }

        $filtered = clone $query;
        $stateCounts = (clone $filtered)
            ->reorder()
            ->selectRaw('state, count(*) as total')
            ->whereNotNull('state')
            ->groupBy('state')
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'state');

        $sectorCounts = (clone $filtered)
            ->reorder()
            ->selectRaw('sector, count(*) as total')
            ->whereNotNull('sector')
            ->groupBy('sector')
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'sector');

        return view('startups.index', [
            'startups' => $query->paginate(20)->withQueryString(),
            'search' => $request->string('search')->value(),
            'filters' => $request->only(['state', 'sector', 'status', 'stage']),
            'states' => Startup::query()->whereNotNull('state')->distinct()->orderBy('state')->pluck('state'),
            'sectors' => Startup::query()->whereNotNull('sector')->distinct()->orderBy('sector')->pluck('sector'),
            'statuses' => Startup::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status'),
            'stages' => Startup::query()->whereNotNull('stage')->distinct()->orderBy('stage')->pluck('stage'),
            'stats' => [
                'total' => (clone $filtered)->reorder()->count(),
                'recognized' => (clone $filtered)->reorder()->where('status', 'dpiit_recognized')->count(),
                'states' => (clone $filtered)->reorder()->whereNotNull('state')->distinct('state')->count('state'),
                'sectors' => (clone $filtered)->reorder()->whereNotNull('sector')->distinct('sector')->count('sector'),
            ],
            'stateLabels' => $stateCounts->keys()->values(),
            'stateValues' => $stateCounts->values(),
            'sectorLabels' => $sectorCounts->keys()->values(),
            'sectorValues' => $sectorCounts->values(),
        ]);
    }

    public function show(Startup $startup): View
    {
        $startup->load(['dataSource', 'metrics', 'milestones', 'documents.uploader']);

        $rawRecords = RawRecord::query()
            ->with(['dataSource', 'ingestionRun'])
            ->where('record_type', 'startup')
            ->where('data_source_id', $startup->data_source_id)
            ->where('external_id', $startup->external_id)
            ->latest('fetched_at')
            ->limit(5)
            ->get();

        $relatedStartups = Startup::query()
            ->with('dataSource')
            ->whereKeyNot($startup->id)
            ->where(function ($query) use ($startup): void {
                $query->when($startup->sector, fn ($builder) => $builder->orWhere('sector', $startup->sector))
                    ->when($startup->state, fn ($builder) => $builder->orWhere('state', $startup->state))
                    ->when($startup->industry, fn ($builder) => $builder->orWhere('industry', $startup->industry));
            })
            ->latest('last_seen_at')
            ->limit(8)
            ->get();

        return view('startups.show', [
            'startup' => $startup,
            'rawRecords' => $rawRecords,
            'relatedStartups' => $relatedStartups,
            'sourceStats' => $this->sourceStats($startup),
            'profileFacts' => $this->profileFacts($startup),
            'complianceFacts' => $this->complianceFacts($startup),
            'timelineFacts' => $this->timelineFacts($startup),
            'metadataRows' => collect($startup->metadata ?? [])->sortKeys(),
        ]);
    }

    private function sourceStats(Startup $startup): array
    {
        return [
            'same_state' => $startup->state
                ? Startup::query()->where('state', $startup->state)->count()
                : null,
            'same_sector' => $startup->sector
                ? Startup::query()->where('sector', $startup->sector)->count()
                : null,
            'same_industry' => $startup->industry
                ? Startup::query()->where('industry', $startup->industry)->count()
                : null,
            'source_startups' => $startup->data_source_id
                ? Startup::query()->where('data_source_id', $startup->data_source_id)->count()
                : null,
        ];
    }

    private function profileFacts(Startup $startup): Collection
    {
        return collect([
            'Legal name' => $startup->name,
            'DPIIT number' => $startup->dpiit_number,
            'Profile ID' => data_get($startup->metadata, 'profile_id') ?? $startup->external_id,
            'Entity type' => $startup->entity_type,
            'Role' => data_get($startup->metadata, 'role'),
            'Country' => data_get($startup->metadata, 'country', 'India'),
            'State' => $startup->state,
            'City' => $startup->city,
            'Industry' => $startup->industry,
            'Sector' => $startup->sector,
            'Stage' => $startup->stage,
            'Rating' => data_get($startup->metadata, 'rating'),
            'Source status' => $startup->dataSource?->status,
        ])->filter(fn ($value) => filled($value) || $value === 0 || $value === false);
    }

    private function complianceFacts(Startup $startup): Collection
    {
        return collect([
            'DPIIT recognition' => data_get($startup->metadata, 'dipp_recognition_status') ?? $startup->status,
            'DPIIT certified' => $this->humanBoolean(data_get($startup->metadata, 'dipp_certified')),
            'Form 56 applied' => $this->humanBoolean(data_get($startup->metadata, 'form_56_applied')),
            'Form 56 status' => data_get($startup->metadata, 'form_56_status'),
            '80-IAC applied' => $this->humanBoolean(data_get($startup->metadata, 'form_80iac_applied')),
            '80-IAC status' => data_get($startup->metadata, 'form_80iac_status'),
            'Published profile' => $this->humanBoolean(data_get($startup->metadata, 'published')),
            'Disabled profile' => $this->humanBoolean(data_get($startup->metadata, 'disabled')),
            'Department' => data_get($startup->metadata, 'department'),
            'Ministry' => data_get($startup->metadata, 'ministry'),
        ])->filter(fn ($value) => filled($value) || $value === 'No');
    }

    private function timelineFacts(Startup $startup): Collection
    {
        return collect([
            'Registered on portal' => $this->timestampMs(data_get($startup->metadata, 'registered_on')),
            'Published on portal' => $this->timestampMs(data_get($startup->metadata, 'published_on')),
            'Last scraped' => $startup->last_seen_at?->toDayDateTimeString(),
            'Source last success' => $startup->dataSource?->last_successful_fetch_at?->toDayDateTimeString(),
            'Created in monitor' => $startup->created_at?->toDayDateTimeString(),
            'Updated in monitor' => $startup->updated_at?->toDayDateTimeString(),
        ])->filter();
    }

    private function humanBoolean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ? 'Yes' : 'No';
    }

    private function timestampMs(mixed $value): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }

        return Carbon::createFromTimestampMs((int) $value)->toDayDateTimeString();
    }
}
