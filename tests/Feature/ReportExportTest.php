<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\Startup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_report_exports_persisted_records(): void
    {
        $user = User::factory()->admin()->create();
        DataSource::query()->create([
            'key' => 'report_source',
            'name' => 'Report Source',
            'category' => 'startup',
            'base_url' => 'https://example.test',
            'source_url' => 'https://example.test',
            'adapter' => 'test',
            'is_active' => true,
            'status' => 'succeeded',
        ]);
        Startup::query()->create(['name' => 'Report Startup', 'state' => 'Gujarat', 'sector' => 'CleanTech', 'status' => 'observed']);

        $response = $this->actingAs($user)
            ->get('/reports/export.csv')
            ->assertOk();

        $this->assertStringContainsString('Report Startup', $response->streamedContent());
    }
}
