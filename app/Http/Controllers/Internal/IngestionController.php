<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\DataSource;
use App\Models\IngestionRun;
use App\Models\RawRecord;
use App\Services\IngestionNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IngestionController extends Controller
{
    public function sources(): JsonResponse
    {
        $sources = DataSource::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'key',
                'name',
                'category',
                'base_url',
                'source_url',
                'adapter',
                'requires_review',
                'metadata',
            ]);

        return response()->json(['data' => $sources]);
    }

    public function startRun(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source_key' => ['required', 'string', Rule::exists('data_sources', 'key')],
            'started_at' => ['nullable', 'date'],
            'metadata' => ['nullable', 'array'],
        ]);

        $source = DataSource::query()->where('key', $validated['source_key'])->firstOrFail();

        $run = IngestionRun::query()->create([
            'data_source_id' => $source->id,
            'status' => 'running',
            'started_at' => $validated['started_at'] ?? now(),
            'metadata' => $validated['metadata'] ?? [],
        ]);

        $source->update(['status' => 'running', 'last_error' => null]);

        return response()->json(['data' => ['id' => $run->id]], 201);
    }

    public function storeRecord(Request $request, IngestionNormalizer $normalizer): JsonResponse
    {
        $validated = $request->validate([
            'run_id' => ['required', 'integer', Rule::exists('ingestion_runs', 'id')],
            'record_type' => ['required', 'string', Rule::in(['startup', 'startup_metric', 'ipr_record', 'innovation_item', 'source_notice'])],
            'external_id' => ['nullable', 'string', 'max:500'],
            'source_url' => ['nullable', 'url'],
            'fetched_at' => ['nullable', 'date'],
            'payload' => ['required', 'array'],
            'normalized' => ['nullable', 'array'],
        ]);

        $run = IngestionRun::query()->with('dataSource')->findOrFail($validated['run_id']);
        $payload = $validated['payload'];
        $normalized = $validated['normalized'] ?? [];
        $hash = hash('sha256', json_encode([
            $run->data_source_id,
            $validated['record_type'],
            $validated['external_id'] ?? null,
            $payload,
            $normalized,
        ], JSON_THROW_ON_ERROR));

        $record = RawRecord::query()->create([
            'data_source_id' => $run->data_source_id,
            'ingestion_run_id' => $run->id,
            'record_type' => $validated['record_type'],
            'external_id' => $validated['external_id'] ?? null,
            'source_url' => $validated['source_url'] ?? null,
            'fetched_at' => $validated['fetched_at'] ?? now(),
            'content_hash' => $hash,
            'payload' => $payload,
            'normalized_payload' => $normalized,
        ]);

        if ($validated['record_type'] !== 'source_notice') {
            $normalizer->persist($record);
        }

        $run->increment('items_stored');

        return response()->json(['data' => ['id' => $record->id]], 201);
    }

    public function completeRun(Request $request, int|string $run): JsonResponse
    {
        $run = IngestionRun::query()->findOrFail($run);
        $sourceId = $run->data_source_id;

        $validated = $request->validate([
            'status' => ['required', Rule::in(['succeeded', 'failed', 'partial'])],
            'items_discovered' => ['nullable', 'integer', 'min:0'],
            'items_stored' => ['nullable', 'integer', 'min:0'],
            'error_message' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
        ]);

        $run->update([
            'status' => $validated['status'],
            'finished_at' => now(),
            'items_discovered' => $validated['items_discovered'] ?? $run->items_discovered,
            'items_stored' => $validated['items_stored'] ?? $run->items_stored,
            'error_message' => $validated['error_message'] ?? null,
            'metadata' => array_merge($run->metadata ?? [], $validated['metadata'] ?? []),
        ]);

        $sourceUpdate = [
            'status' => $validated['status'],
            'last_record_count' => $validated['items_stored'] ?? $run->items_stored,
        ];

        if ($validated['status'] === 'failed') {
            $sourceUpdate['last_failed_fetch_at'] = now();
            $sourceUpdate['last_error'] = $validated['error_message'] ?? 'Scrape failed without an error message.';
        } else {
            $sourceUpdate['last_successful_fetch_at'] = now();
            $sourceUpdate['last_error'] = null;
        }

        DataSource::query()->whereKey($sourceId)->update($sourceUpdate);

        return response()->json(['data' => ['id' => $run->id, 'status' => $run->status]]);
    }
}
