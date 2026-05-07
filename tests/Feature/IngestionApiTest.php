<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\Startup;
use App\Models\StartupMetric;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngestionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_token_is_required(): void
    {
        $this->getJson('/internal/ingestion/sources')->assertUnauthorized();
    }

    public function test_ingestion_run_stores_raw_and_normalized_startup_records(): void
    {
        $source = DataSource::query()->create([
            'key' => 'test_source',
            'name' => 'Test Source',
            'category' => 'startup',
            'base_url' => 'https://example.test',
            'source_url' => 'https://example.test/startups',
            'adapter' => 'test_adapter',
            'is_active' => true,
            'status' => 'pending',
        ]);

        $headers = ['Authorization' => 'Bearer test-internal-token'];

        $runId = $this->withHeaders($headers)
            ->postJson('/internal/ingestion/runs', ['source_key' => $source->key])
            ->assertCreated()
            ->json('data.id');

        $this->withHeaders($headers)
            ->postJson('/internal/ingestion/records', [
                'run_id' => $runId,
                'record_type' => 'startup',
                'external_id' => 'dpiit-1',
                'source_url' => 'https://example.test/startups/1',
                'payload' => ['raw' => ['name' => 'Aadhaar Labs']],
                'normalized' => [
                    'external_id' => 'dpiit-1',
                    'name' => 'Aadhaar Labs',
                    'dpiit_number' => 'DPIIT0001',
                    'state' => 'Karnataka',
                    'sector' => 'AI',
                    'status' => 'dpiit_recognized',
                    'source_url' => 'https://example.test/startups/1',
                ],
            ])
            ->assertCreated();

        $this->withHeaders($headers)
            ->postJson("/internal/ingestion/runs/{$runId}/complete", [
                'status' => 'succeeded',
                'items_discovered' => 1,
                'items_stored' => 1,
            ])
            ->assertOk();

        $this->assertDatabaseHas('startups', [
            'name' => 'Aadhaar Labs',
            'state' => 'Karnataka',
            'sector' => 'AI',
        ]);
        $this->assertSame(1, Startup::query()->count());
        $this->assertDatabaseHas('data_sources', [
            'key' => 'test_source',
            'status' => 'succeeded',
            'last_record_count' => 1,
        ]);
    }

    public function test_startup_metrics_are_database_driven(): void
    {
        $source = DataSource::query()->create([
            'key' => 'metrics',
            'name' => 'Metrics',
            'category' => 'startup',
            'base_url' => 'https://example.test',
            'source_url' => 'https://example.test',
            'adapter' => 'metrics',
            'is_active' => true,
            'status' => 'pending',
        ]);

        $headers = ['Authorization' => 'Bearer test-internal-token'];
        $runId = $this->withHeaders($headers)->postJson('/internal/ingestion/runs', ['source_key' => $source->key])->json('data.id');

        $this->withHeaders($headers)->postJson('/internal/ingestion/records', [
            'run_id' => $runId,
            'record_type' => 'startup_metric',
            'external_id' => 'metric-1',
            'payload' => ['count' => 42],
            'normalized' => [
                'external_id' => 'metric-1',
                'metric_key' => 'dpiit_recognized_startups',
                'metric_label' => 'DPIIT recognized startups',
                'metric_value' => 42,
                'unit' => 'count',
                'state' => 'Tamil Nadu',
            ],
        ])->assertCreated();

        $this->assertSame('42.00', StartupMetric::query()->first()->metric_value);
    }
}
