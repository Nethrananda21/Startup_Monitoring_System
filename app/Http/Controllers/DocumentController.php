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
    public function index(Request $request): View
    {
        $query = StartupDocument::query()->with(['startup', 'uploader'])->latest();

        if ($startupId = $request->integer('startup_id')) {
            $query->where('startup_id', $startupId);
        }

        if ($type = $request->string('document_type')->trim()->value()) {
            $query->where('document_type', $type);
        }

        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('original_name', 'like', "%{$search}%")
                    ->orWhere('checksum', 'like', "%{$search}%")
                    ->orWhereHas('startup', fn ($startup) => $startup->where('name', 'like', "%{$search}%"));
            });
        }

        $filtered = clone $query;

        return view('documents.index', [
            'documents' => $query->paginate(20)->withQueryString(),
            'startups' => Startup::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'types' => StartupDocument::query()->whereNotNull('document_type')->distinct()->orderBy('document_type')->pluck('document_type'),
            'statuses' => StartupDocument::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status'),
            'filters' => [
                'search' => $request->string('search')->value(),
                'startup_id' => $request->integer('startup_id') ?: null,
                'document_type' => $request->string('document_type')->value(),
                'status' => $request->string('status')->value(),
            ],
            'stats' => [
                'total' => (clone $filtered)->reorder()->count(),
                'active' => (clone $filtered)->reorder()->where('status', 'active')->count(),
                'linked' => (clone $filtered)->reorder()->whereNotNull('startup_id')->count(),
                'size_mb' => round((float) (clone $filtered)->reorder()->sum('size_bytes') / 1024 / 1024, 2),
            ],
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

    public function show(StartupDocument $document): View
    {
        $document->load(['startup.dataSource', 'uploader']);

        $auditEvents = AuditEvent::query()
            ->where('auditable_type', StartupDocument::class)
            ->where('auditable_id', $document->id)
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('documents.show', [
            'document' => $document,
            'auditEvents' => $auditEvents,
            'exists' => Storage::disk($document->storage_disk)->exists($document->storage_path),
            'facts' => collect([
                'Original file' => $document->original_name,
                'Document type' => $document->document_type,
                'Status' => $document->status,
                'Version' => 'v'.$document->version,
                'MIME type' => $document->mime_type,
                'Size' => number_format((float) $document->size_bytes / 1024, 1).' KB',
                'Checksum' => $document->checksum,
                'Storage disk' => $document->storage_disk,
                'Storage path' => $document->storage_path,
                'Uploaded by' => $document->uploader?->name,
                'Uploaded at' => $document->created_at?->toDayDateTimeString(),
                'Linked startup' => $document->startup?->name,
            ])->filter(fn ($value) => filled($value)),
            'metadataRows' => collect($document->metadata ?? [])->sortKeys(),
        ]);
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
