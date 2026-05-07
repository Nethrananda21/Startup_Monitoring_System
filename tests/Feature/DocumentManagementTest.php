<?php

namespace Tests\Feature;

use App\Models\Startup;
use App\Models\StartupDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_can_upload_and_download_private_document(): void
    {
        config(['filesystems.documents_disk' => 'private']);
        Storage::fake('private');

        $user = User::factory()->admin()->create();
        $startup = Startup::query()->create(['name' => 'Document Startup', 'status' => 'observed']);

        $this->actingAs($user)
            ->post('/documents', [
                'startup_id' => $startup->id,
                'document_type' => 'compliance',
                'document' => UploadedFile::fake()->create('compliance.pdf', 128, 'application/pdf'),
            ])
            ->assertRedirect('/documents');

        $document = StartupDocument::query()->firstOrFail();
        Storage::disk('private')->assertExists($document->storage_path);

        $this->actingAs($user)
            ->get(route('documents.download', $document))
            ->assertOk();

        $this->assertDatabaseHas('audit_events', [
            'event' => 'document.downloaded',
            'auditable_id' => $document->id,
        ]);
    }
}
