<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\GrantAllocation;
use App\Models\InnovationItem;
use App\Models\IngestionRun;
use App\Models\IprRecord;
use App\Models\Milestone;
use App\Models\RawRecord;
use App\Models\Startup;
use App\Models\StartupDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_official_can_view_informative_startup_detail_dossier(): void
    {
        $user = User::factory()->admin()->create();
        $source = DataSource::query()->create([
            'key' => 'startup_india_public',
            'name' => 'Startup India public portal',
            'category' => 'startup',
            'base_url' => 'https://www.startupindia.gov.in',
            'source_url' => 'https://www.startupindia.gov.in/content/sih/en/search.html?roles=Startup',
            'adapter' => 'startup_india_public',
            'is_active' => true,
            'status' => 'succeeded',
            'last_successful_fetch_at' => now(),
        ]);
        $startup = Startup::query()->create([
            'data_source_id' => $source->id,
            'external_id' => 'profile-1',
            'name' => 'Detailed Startup Private Limited',
            'dpiit_number' => 'DIPP999999',
            'industry' => 'AI',
            'sector' => 'Machine Learning',
            'stage' => 'Validation',
            'state' => 'Karnataka',
            'city' => 'Bengaluru Urban',
            'status' => 'dpiit_recognized',
            'source_url' => 'https://www.startupindia.gov.in/content/sih/en/profile.Startup.profile-1.html',
            'last_seen_at' => now(),
            'metadata' => [
                'profile_id' => 'profile-1',
                'role' => 'Startup',
                'dipp_recognition_status' => 'RECOGNISED',
                'dipp_certified' => true,
                'form_80iac_applied' => false,
                'published' => true,
                'registered_on' => 1700000000000,
            ],
        ]);
        $run = IngestionRun::query()->create([
            'data_source_id' => $source->id,
            'status' => 'succeeded',
            'started_at' => now(),
            'finished_at' => now(),
        ]);
        RawRecord::query()->create([
            'data_source_id' => $source->id,
            'ingestion_run_id' => $run->id,
            'record_type' => 'startup',
            'external_id' => 'profile-1',
            'source_url' => $startup->source_url,
            'fetched_at' => now(),
            'content_hash' => hash('sha256', 'profile-1'),
            'payload' => ['profile' => ['name' => 'Detailed Startup Private Limited', 'dippNumber' => 'DIPP999999']],
            'normalized_payload' => ['name' => 'Detailed Startup Private Limited'],
        ]);

        $this->actingAs($user)
            ->get(route('startups.show', $startup))
            ->assertOk()
            ->assertSee('Recognition And Compliance', false)
            ->assertSee('Source Trace', false)
            ->assertSee('Raw Ingestion Payload', false)
            ->assertSee('DIPP999999', false)
            ->assertSee('Machine Learning', false)
            ->assertSee('80-IAC applied', false);
    }

    public function test_official_can_trace_ipr_and_innovation_records_to_raw_ingestion(): void
    {
        $user = User::factory()->admin()->create();
        $iprSource = DataSource::query()->create([
            'key' => 'ip_test',
            'name' => 'IP India Dashboard',
            'category' => 'ipr',
            'base_url' => 'https://ipindia.gov.in',
            'source_url' => 'https://ipindia.gov.in/ip-dashboard',
            'adapter' => 'ip_india_dashboard',
            'is_active' => true,
            'status' => 'succeeded',
            'last_successful_fetch_at' => now(),
        ]);
        $innovationSource = DataSource::query()->create([
            'key' => 'innovation_test',
            'name' => 'India Innovation Portal',
            'category' => 'innovation',
            'base_url' => 'https://www.india.gov.in',
            'source_url' => 'https://www.india.gov.in/category/science-it-communication/subcategory/research-development/details/information-on-india-innovation-portal',
            'adapter' => 'india_innovation_portal',
            'is_active' => true,
            'status' => 'succeeded',
            'last_successful_fetch_at' => now(),
        ]);
        $run = IngestionRun::query()->create([
            'data_source_id' => $iprSource->id,
            'status' => 'succeeded',
            'started_at' => now(),
            'finished_at' => now(),
        ]);
        $innovationRun = IngestionRun::query()->create([
            'data_source_id' => $innovationSource->id,
            'status' => 'succeeded',
            'started_at' => now(),
            'finished_at' => now(),
        ]);
        $ipr = IprRecord::query()->create([
            'data_source_id' => $iprSource->id,
            'external_id' => 'ipr-1',
            'ipr_type' => 'patent',
            'application_number' => '202611000001',
            'title' => 'Public Patent Record',
            'applicant' => 'Research Applicant',
            'status' => 'published',
            'jurisdiction' => 'India',
            'last_seen_at' => now(),
            'metadata' => ['office' => 'Delhi'],
        ]);
        $innovation = InnovationItem::query()->create([
            'data_source_id' => $innovationSource->id,
            'external_id' => 'innovation-1',
            'title' => 'National Innovation Listing',
            'category' => 'Research',
            'organization' => 'Public Research Body',
            'state' => 'Delhi',
            'summary' => 'A real public source item captured by ingestion.',
            'last_seen_at' => now(),
            'metadata' => ['portal_section' => 'Research and Development'],
        ]);
        RawRecord::query()->create([
            'data_source_id' => $iprSource->id,
            'ingestion_run_id' => $run->id,
            'record_type' => 'ipr_record',
            'external_id' => 'ipr-1',
            'source_url' => $iprSource->source_url,
            'fetched_at' => now(),
            'content_hash' => hash('sha256', 'ipr-1'),
            'payload' => ['title' => 'Public Patent Record'],
            'normalized_payload' => ['application_number' => '202611000001'],
        ]);
        RawRecord::query()->create([
            'data_source_id' => $innovationSource->id,
            'ingestion_run_id' => $innovationRun->id,
            'record_type' => 'innovation_item',
            'external_id' => 'innovation-1',
            'source_url' => $innovationSource->source_url,
            'fetched_at' => now(),
            'content_hash' => hash('sha256', 'innovation-1'),
            'payload' => ['title' => 'National Innovation Listing'],
            'normalized_payload' => ['category' => 'Research'],
        ]);

        $this->actingAs($user)
            ->get(route('ipr.show', $ipr))
            ->assertOk()
            ->assertSee('Source Trace', false)
            ->assertSee('Raw Ingestion Payload', false)
            ->assertSee('202611000001', false);

        $this->actingAs($user)
            ->get(route('innovation.show', $innovation))
            ->assertOk()
            ->assertSee('Source Trace', false)
            ->assertSee('Raw Ingestion Payload', false)
            ->assertSee('A real public source item captured by ingestion.', false);
    }

    public function test_official_can_use_operational_milestone_document_and_grant_detail_pages(): void
    {
        Storage::fake('private');

        $user = User::factory()->admin()->create();
        $startup = Startup::query()->create([
            'name' => 'Operational Startup',
            'dpiit_number' => 'DIPP123456',
            'sector' => 'Clean Energy',
            'state' => 'Gujarat',
            'status' => 'dpiit_recognized',
        ]);
        $milestone = Milestone::query()->create([
            'startup_id' => $startup->id,
            'title' => 'Prototype validation',
            'status' => 'in_progress',
            'due_date' => now()->addMonth()->toDateString(),
            'owner_department' => 'DPIIT',
            'notes' => 'Validation plan reviewed by officials.',
        ]);

        $this->actingAs($user)
            ->post(route('documents.store'), [
                'startup_id' => $startup->id,
                'document_type' => 'compliance',
                'document' => UploadedFile::fake()->create('compliance.pdf', 12, 'application/pdf'),
            ])
            ->assertRedirect(route('documents.index'));

        $document = StartupDocument::query()->firstOrFail();
        $grant = GrantAllocation::query()->create([
            'startup_id' => $startup->id,
            'scheme_name' => 'Seed Support Scheme',
            'amount' => 2500000,
            'currency' => 'INR',
            'status' => 'approved',
            'approved_at' => now(),
            'department' => 'DPIIT',
            'notes' => 'Approved after eligibility review.',
        ]);

        $this->actingAs($user)
            ->get(route('milestones.index'))
            ->assertOk()
            ->assertSee('Milestone Register', false)
            ->assertSee('Record Milestone', false);

        $this->actingAs($user)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Secure Document Register', false)
            ->assertSee('Upload Secure Document', false);

        $this->actingAs($user)
            ->get(route('grants.index'))
            ->assertOk()
            ->assertSee('Grant Allocation Register', false)
            ->assertSee('Record Real Grant Allocation', false);

        $this->actingAs($user)
            ->get(route('milestones.show', $milestone))
            ->assertOk()
            ->assertSee('Milestone Facts', false)
            ->assertSee('Linked Documents', false)
            ->assertSee('Prototype validation', false);

        $this->actingAs($user)
            ->get(route('documents.show', $document))
            ->assertOk()
            ->assertSee('Document Facts', false)
            ->assertSee('Integrity Check', false)
            ->assertSee('SHA-256 checksum', false);

        $this->actingAs($user)
            ->get(route('grants.show', $grant))
            ->assertOk()
            ->assertSee('Grant Facts', false)
            ->assertSee('Funding Lifecycle', false)
            ->assertSee('Seed Support Scheme', false);
    }
}
