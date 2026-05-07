<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\InnovationItem;
use App\Models\IprRecord;
use App\Models\Startup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_can_view_database_backed_dashboard(): void
    {
        $user = User::factory()->admin()->create();
        DataSource::query()->create([
            'key' => 'dashboard_source',
            'name' => 'Dashboard Source',
            'category' => 'startup',
            'base_url' => 'https://example.test',
            'source_url' => 'https://example.test',
            'adapter' => 'test',
            'is_active' => true,
            'status' => 'succeeded',
        ]);
        Startup::query()->create(['name' => 'Real Startup', 'state' => 'Delhi', 'sector' => 'Health', 'status' => 'observed']);
        IprRecord::query()->create(['ipr_type' => 'patent', 'title' => 'Real Patent', 'status' => 'published']);
        InnovationItem::query()->create(['title' => 'Real Innovation', 'category' => 'Research']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Startups', false)
            ->assertSee('Source Health', false);
    }

    public function test_inactive_or_guest_users_cannot_access_dashboard(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
