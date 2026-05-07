<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Startup;
use App\Models\StartupDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(): View
    {
        return view('documents.index', [
            'documents' => StartupDocument::query()->with(['startup', 'uploader'])->latest()->paginate(20),
            'startups' => Startup::query()->orderBy('name')->limit(200)->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'startup_id' => ['nullable', 'integer', 'exists:startups,id'],
            'document_type' => ['required', 'string', 'max:100'],
            'document' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,csv,png,jpg,jpeg'],
        ]);

        $file = $request->file('document');
        $disk = config('filesystems.documents_disk', 'private');
        $checksum = hash_file('sha256', $file->getRealPath());
        $version = StartupDocument::query()
            ->where('startup_id', $validated['startup_id'] ?? null)
            ->where('document_type', $validated['document_type'])
            ->max('version') + 1;
        $path = sprintf(
            'startup-documents/%s/%s-%s.%s',
            $validated['startup_id'] ?? 'unassigned',
            now()->format('YmdHis'),
            Str::uuid(),
            $file->getClientOriginalExtension()
        );

        Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()));

        $document = StartupDocument::query()->create([
            'startup_id' => $validated['startup_id'] ?? null,
            'uploaded_by' => $request->user()->id,
            'document_type' => $validated['document_type'],
            'original_name' => $file->getClientOriginalName(),
            'storage_disk' => $disk,
            'storage_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'checksum' => $checksum,
            'version' => $version,
            'status' => 'active',
            'metadata' => ['client_extension' => $file->getClientOriginalExtension()],
        ]);

        AuditEvent::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'document.uploaded',
            'auditable_type' => StartupDocument::class,
            'auditable_id' => $document->id,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'metadata' => ['checksum' => $checksum],
            'created_at' => now(),
        ]);

        return redirect()->route('documents.index')->with('status', 'Document uploaded securely.');
    }

    public function download(Request $request, StartupDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk($document->storage_disk)->exists($document->storage_path), 404);

        AuditEvent::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'document.downloaded',
            'auditable_type' => StartupDocument::class,
            'auditable_id' => $document->id,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'created_at' => now(),
        ]);

        return Storage::disk($document->storage_disk)->download(
            $document->storage_path,
            $document->original_name,
            ['Content-Type' => $document->mime_type]
        );
    }
}
