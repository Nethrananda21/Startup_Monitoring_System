<?php

namespace App\Services;

use App\Models\InnovationItem;
use App\Models\IprRecord;
use App\Models\RawRecord;
use App\Models\Startup;
use App\Models\StartupMetric;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class IngestionNormalizer
{
    public function persist(RawRecord $record): ?Model
    {
        $payload = $record->normalized_payload ?: [];

        return match ($record->record_type) {
            'startup' => $this->persistStartup($record, $payload),
            'startup_metric' => $this->persistStartupMetric($record, $payload),
            'ipr_record' => $this->persistIprRecord($record, $payload),
            'innovation_item' => $this->persistInnovationItem($record, $payload),
            default => null,
        };
    }

    private function persistStartup(RawRecord $record, array $payload): Startup
    {
        $externalId = $this->externalId($payload, [
            'dpiit_number',
            'registration_number',
            'name',
            'state',
            'source_url',
        ]);

        return Startup::query()->updateOrCreate(
            ['data_source_id' => $record->data_source_id, 'external_id' => $externalId],
            [
                'name' => Arr::get($payload, 'name', 'Unnamed startup'),
                'dpiit_number' => Arr::get($payload, 'dpiit_number'),
                'registration_number' => Arr::get($payload, 'registration_number'),
                'entity_type' => Arr::get($payload, 'entity_type'),
                'industry' => Arr::get($payload, 'industry'),
                'sector' => Arr::get($payload, 'sector'),
                'stage' => Arr::get($payload, 'stage'),
                'state' => Arr::get($payload, 'state'),
                'district' => Arr::get($payload, 'district'),
                'city' => Arr::get($payload, 'city'),
                'recognition_date' => $this->dateOrNull(Arr::get($payload, 'recognition_date')),
                'incorporation_year' => Arr::get($payload, 'incorporation_year'),
                'employees_count' => Arr::get($payload, 'employees_count'),
                'status' => Arr::get($payload, 'status', 'observed'),
                'source_url' => Arr::get($payload, 'source_url', $record->source_url),
                'last_seen_at' => $record->fetched_at ?? now(),
                'metadata' => Arr::get($payload, 'metadata', []),
            ],
        );
    }

    private function persistStartupMetric(RawRecord $record, array $payload): StartupMetric
    {
        $identity = [
            'data_source_id' => $record->data_source_id,
            'metric_key' => Arr::get($payload, 'metric_key', 'observed_metric'),
            'period' => Arr::get($payload, 'period'),
            'state' => Arr::get($payload, 'state'),
            'sector' => Arr::get($payload, 'sector'),
            'industry' => Arr::get($payload, 'industry'),
        ];

        return StartupMetric::query()->updateOrCreate(
            $identity,
            [
                'startup_id' => Arr::get($payload, 'startup_id'),
                'metric_label' => Arr::get($payload, 'metric_label', Str::headline($identity['metric_key'])),
                'metric_value' => (float) Arr::get($payload, 'metric_value', 0),
                'unit' => Arr::get($payload, 'unit', 'count'),
                'source_url' => Arr::get($payload, 'source_url', $record->source_url),
                'observed_at' => $this->dateTimeOrNull(Arr::get($payload, 'observed_at')) ?? $record->fetched_at ?? now(),
                'metadata' => Arr::get($payload, 'metadata', []),
            ],
        );
    }

    private function persistIprRecord(RawRecord $record, array $payload): IprRecord
    {
        $externalId = $this->externalId($payload, [
            'application_number',
            'title',
            'applicant',
            'ipr_type',
            'source_url',
        ]);

        return IprRecord::query()->updateOrCreate(
            ['data_source_id' => $record->data_source_id, 'external_id' => $externalId],
            [
                'ipr_type' => Arr::get($payload, 'ipr_type', 'patent'),
                'application_number' => Arr::get($payload, 'application_number'),
                'title' => Arr::get($payload, 'title'),
                'applicant' => Arr::get($payload, 'applicant'),
                'filing_date' => $this->dateOrNull(Arr::get($payload, 'filing_date')),
                'status' => Arr::get($payload, 'status'),
                'jurisdiction' => Arr::get($payload, 'jurisdiction', 'IN'),
                'source_url' => Arr::get($payload, 'source_url', $record->source_url),
                'last_seen_at' => $record->fetched_at ?? now(),
                'metadata' => Arr::get($payload, 'metadata', []),
            ],
        );
    }

    private function persistInnovationItem(RawRecord $record, array $payload): InnovationItem
    {
        $externalId = $this->externalId($payload, [
            'title',
            'category',
            'organization',
            'source_url',
        ]);

        return InnovationItem::query()->updateOrCreate(
            ['data_source_id' => $record->data_source_id, 'external_id' => $externalId],
            [
                'title' => Arr::get($payload, 'title', 'Untitled innovation item'),
                'category' => Arr::get($payload, 'category'),
                'organization' => Arr::get($payload, 'organization'),
                'state' => Arr::get($payload, 'state'),
                'summary' => Arr::get($payload, 'summary'),
                'published_at' => $this->dateTimeOrNull(Arr::get($payload, 'published_at')),
                'source_url' => Arr::get($payload, 'source_url', $record->source_url),
                'last_seen_at' => $record->fetched_at ?? now(),
                'metadata' => Arr::get($payload, 'metadata', []),
            ],
        );
    }

    private function externalId(array $payload, array $keys): string
    {
        if ($explicit = Arr::get($payload, 'external_id')) {
            return (string) $explicit;
        }

        $fingerprint = collect($keys)
            ->map(fn (string $key) => Arr::get($payload, $key))
            ->filter()
            ->implode('|');

        return hash('sha256', $fingerprint !== '' ? $fingerprint : json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function dateOrNull(mixed $value): ?string
    {
        return $this->dateTimeOrNull($value)?->toDateString();
    }

    private function dateTimeOrNull(mixed $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
