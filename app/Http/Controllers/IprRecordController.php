<?php

namespace App\Http\Controllers;

use App\Models\DataSource;
use App\Models\IprRecord;
use App\Models\RawRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IprRecordController extends Controller
{
    public function index(Request $request): View
    {
        $query = IprRecord::query()->with('dataSource')->latest('last_seen_at');

        if ($type = $request->string('type')->trim()->value()) {
            $query->where('ipr_type', $type);
        }

        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }

        if ($source = $request->integer('source_id')) {
            $query->where('data_source_id', $source);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('applicant', 'like', "%{$search}%")
                    ->orWhere('application_number', 'like', "%{$search}%");
            });
        }

        $filtered = clone $query;

        return view('ipr.index', [
            'records' => $query->paginate(20)->withQueryString(),
            'types' => IprRecord::query()->select('ipr_type')->distinct()->pluck('ipr_type')->filter()->values(),
            'statuses' => IprRecord::query()->select('status')->distinct()->pluck('status')->filter()->values(),
            'sources' => DataSource::query()->where('category', 'ipr')->orderBy('name')->get(),
            'search' => $request->string('search')->value(),
            'selectedType' => $request->string('type')->value(),
            'selectedStatus' => $request->string('status')->value(),
            'selectedSource' => $request->integer('source_id') ?: null,
            'stats' => [
                'total' => (clone $filtered)->reorder()->count(),
                'types' => (clone $filtered)->reorder()->whereNotNull('ipr_type')->distinct('ipr_type')->count('ipr_type'),
                'sources' => (clone $filtered)->reorder()->whereNotNull('data_source_id')->distinct('data_source_id')->count('data_source_id'),
                'fresh' => (clone $filtered)->reorder()->where('last_seen_at', '>=', now()->subDay())->count(),
            ],
            'typeCounts' => (clone $filtered)
                ->reorder()
                ->selectRaw('ipr_type, count(*) as total')
                ->whereNotNull('ipr_type')
                ->groupBy('ipr_type')
                ->orderByDesc('total')
                ->limit(8)
                ->pluck('total', 'ipr_type'),
            'statusCounts' => (clone $filtered)
                ->reorder()
                ->selectRaw('status, count(*) as total')
                ->whereNotNull('status')
                ->groupBy('status')
                ->orderByDesc('total')
                ->limit(8)
                ->pluck('total', 'status'),
        ]);
    }

    public function show(IprRecord $record): View
    {
        $record->load('dataSource');

        $rawRecords = RawRecord::query()
            ->with(['dataSource', 'ingestionRun'])
            ->where('record_type', 'ipr_record')
            ->where('data_source_id', $record->data_source_id)
            ->where('external_id', $record->external_id)
            ->latest('fetched_at')
            ->limit(5)
            ->get();

        $relatedRecords = IprRecord::query()
            ->with('dataSource')
            ->whereKeyNot($record->id)
            ->where(function ($query) use ($record): void {
                $query->when($record->ipr_type, fn ($builder) => $builder->orWhere('ipr_type', $record->ipr_type))
                    ->when($record->applicant, fn ($builder) => $builder->orWhere('applicant', $record->applicant))
                    ->when($record->status, fn ($builder) => $builder->orWhere('status', $record->status));
            })
            ->latest('last_seen_at')
            ->limit(8)
            ->get();

        return view('ipr.show', [
            'record' => $record,
            'rawRecords' => $rawRecords,
            'relatedRecords' => $relatedRecords,
            'facts' => collect([
                'Title' => $record->title,
                'Type' => $record->ipr_type,
                'Application number' => $record->application_number,
                'Applicant' => $record->applicant,
                'Status' => $record->status,
                'Jurisdiction' => $record->jurisdiction,
                'Filing date' => $record->filing_date?->toFormattedDateString(),
                'Last seen' => $record->last_seen_at?->toDayDateTimeString(),
            ])->filter(fn ($value) => filled($value)),
            'sourceFacts' => collect([
                'Data source' => $record->dataSource?->name,
                'Source status' => $record->dataSource?->status,
                'Adapter' => $record->dataSource?->adapter,
                'Requires review' => $record->dataSource?->requires_review ? 'Yes' : 'No',
                'Last source success' => $record->dataSource?->last_successful_fetch_at?->toDayDateTimeString(),
                'External ID' => $record->external_id,
            ])->filter(fn ($value) => filled($value)),
            'metadataRows' => collect($record->metadata ?? [])->sortKeys(),
        ]);
    }
}
