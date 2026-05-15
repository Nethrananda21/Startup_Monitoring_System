<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Milestone;
use App\Models\Startup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MilestoneController extends Controller
{
    public function index(Request $request): View
    {
        $query = Milestone::query()
            ->with('startup')
            ->orderByRaw("case status when 'blocked' then 1 when 'pending' then 2 when 'in_progress' then 3 else 4 end")
            ->orderBy('due_date');

        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }

        if ($department = $request->string('department')->trim()->value()) {
            $query->where('owner_department', $department);
        }

        if ($startupId = $request->integer('startup_id')) {
            $query->where('startup_id', $startupId);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('startup', fn ($startup) => $startup->where('name', 'like', "%{$search}%"));
            });
        }

        $filtered = clone $query;

        return view('milestones.index', [
            'milestones' => $query->paginate(20)->withQueryString(),
            'startups' => Startup::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'statuses' => ['pending', 'in_progress', 'blocked', 'completed'],
            'departments' => Milestone::query()->whereNotNull('owner_department')->distinct()->orderBy('owner_department')->pluck('owner_department'),
            'filters' => [
                'search' => $request->string('search')->value(),
                'status' => $request->string('status')->value(),
                'department' => $request->string('department')->value(),
                'startup_id' => $request->integer('startup_id') ?: null,
            ],
            'stats' => [
                'total' => (clone $filtered)->reorder()->count(),
                'open' => (clone $filtered)->reorder()->whereIn('status', ['pending', 'in_progress', 'blocked'])->count(),
                'blocked' => (clone $filtered)->reorder()->where('status', 'blocked')->count(),
                'due_soon' => (clone $filtered)->reorder()->whereNotNull('due_date')->whereBetween('due_date', [now()->toDateString(), now()->addDays(14)->toDateString()])->count(),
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
            'startup_id' => ['required', 'integer', 'exists:startups,id'],
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:pending,in_progress,blocked,completed'],
            'due_date' => ['nullable', 'date'],
            'owner_department' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $milestone = Milestone::query()->create($validated);

        AuditEvent::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'milestone.created',
            'auditable_type' => Milestone::class,
            'auditable_id' => $milestone->id,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('milestones.index')->with('status', 'Milestone recorded.');
    }

    public function show(Milestone $milestone): View
    {
        $milestone->load(['startup.dataSource', 'startup.documents', 'startup.metrics']);

        return view('milestones.show', [
            'milestone' => $milestone,
            'facts' => collect([
                'Milestone' => $milestone->title,
                'Status' => $milestone->status,
                'Owner department' => $milestone->owner_department,
                'Due date' => $milestone->due_date?->toFormattedDateString(),
                'Completed at' => $milestone->completed_at?->toDayDateTimeString(),
                'Startup' => $milestone->startup?->name,
                'DPIIT number' => $milestone->startup?->dpiit_number,
                'Startup stage' => $milestone->startup?->stage,
            ])->filter(fn ($value) => filled($value)),
            'metadataRows' => collect($milestone->metadata ?? [])->sortKeys(),
        ]);
    }
}
