<?php

namespace Tests\Unit;

use App\Models\DataSource;
use App\Models\IngestionRun;
use App\Models\RawRecord;
use App\Models\Startup;
use App\Services\IngestionNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngestionNormalizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_startup_records_are_upserted_by_source_and_external_id(): void
    {
        $source = DataSource::query()->create([
            'key' => 'normalizer',
            'name' => 'Normalizer',
            'category' => 'startup',
            'base_url' => 'https://example.test',
            'source_url' => 'https://example.test',
            'adapter' => 'test',
            'is_active' => true,
            'status' => 'pending',
        ]);
        $run = IngestionRun::query()->create(['data_source_id' => $source->id, 'status' => 'running']);

        foreach (['first', 'second'] as $name) {
            $record = RawRecord::query()->create([
                'data_source_id' => $source->id,
                'ingestion_run_id' => $run->id,
                'record_type' => 'startup',
                'external_id' => 'same-id',
                'content_hash' => hash('sha256', $name),
                'payload' => ['name' => $name],
                'normalized_payload' => ['external_id' => 'same-id', 'name' => $name, 'state' => 'Kerala'],
            ]);

            app(IngestionNormalizer::class)->persist($record);
        }

        $this->assertSame(1, Startup::query()->count());
        $this->assertDatabaseHas('startups', ['external_id' => 'same-id', 'name' => 'second']);
    }
}
