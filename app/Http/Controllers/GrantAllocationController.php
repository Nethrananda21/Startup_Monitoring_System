<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\GrantAllocation;
use App\Models\Startup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GrantAllocationController extends Controller
{
    public function index(Request $request): View
    {
        $query = GrantAllocation::query()->with('startup')->latest();

        if ($startupId = $request->integer('startup_id')) {
            $query->where('startup_id', $startupId);
        }

        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }

        if ($department = $request->string('department')->trim()->value()) {
            $query->where('department', $department);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('scheme_name', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('startup', fn ($startup) => $startup->where('name', 'like', "%{$search}%"));
            });
        }

        $filtered = clone $query;

        return view('grants.index', [
            'grants' => $query->paginate(20)->withQueryString(),
            'totalApproved' => (clone $filtered)->reorder()->whereIn('status', ['approved', 'disbursed'])->sum('amount'),
            'startups' => Startup::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'statuses' => ['proposed', 'approved', 'disbursed', 'rejected'],
            'departments' => GrantAllocation::query()->whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
            'filters' => [
                'search' => $request->string('search')->value(),
                'startup_id' => $request->integer('startup_id') ?: null,
                'status' => $request->string('status')->value(),
                'department' => $request->string('department')->value(),
            ],
            'stats' => [
                'total' => (clone $filtered)->reorder()->count(),
                'proposed' => (clone $filtered)->reorder()->where('status', 'proposed')->count(),
                'approved' => (clone $filtered)->reorder()->whereIn('status', ['approved', 'disbursed'])->count(),
                'allocated' => (clone $filtered)->reorder()->whereIn('status', ['approved', 'disbursed'])->sum('amount'),
            ],
            'statusCounts' => (clone $filtered)
                ->reorder()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->orderByDesc('total')
                ->pluck('total', 'status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'startup_id' => ['nullable', 'integer', 'exists:startups,id'],
            'scheme_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'status' => ['required', 'string', 'in:proposed,approved,disbursed,rejected'],
            'approved_at' => ['nullable', 'date'],
            'disbursed_at' => ['nullable', 'date'],
            'department' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $grant = GrantAllocation::query()->create($validated);

        AuditEvent::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'grant.created',
            'auditable_type' => GrantAllocation::class,
            'auditable_id' => $grant->id,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('grants.index')->with('status', 'Grant allocation recorded.');
    }

    public function show(GrantAllocation $grant): View
    {
        $grant->load('startup.dataSource');

        $auditEvents = AuditEvent::query()
            ->where('auditable_type', GrantAllocation::class)
            ->where('auditable_id', $grant->id)
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('grants.show', [
            'grant' => $grant,
            'auditEvents' => $auditEvents,
            'facts' => collect([
                'Scheme' => $grant->scheme_name,
                'Startup' => $grant->startup?->name,
                'DPIIT number' => $grant->startup?->dpiit_number,
                'Amount' => $grant->currency.' '.number_format((float) $grant->amount, 2),
                'Status' => $grant->status,
                'Department' => $grant->department,
                'Approved at' => $grant->approved_at?->toDayDateTimeString(),
                'Disbursed at' => $grant->disbursed_at?->toDayDateTimeString(),
                'Recorded at' => $grant->created_at?->toDayDateTimeString(),
            ])->filter(fn ($value) => filled($value)),
            'metadataRows' => collect($grant->metadata ?? [])->sortKeys(),
        ]);
    }
}
