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
    public function index(): View
    {
        return view('milestones.index', [
            'milestones' => Milestone::query()
                ->with('startup')
                ->orderByRaw("case status when 'blocked' then 1 when 'pending' then 2 when 'in_progress' then 3 else 4 end")
                ->orderBy('due_date')
                ->paginate(20),
            'startups' => Startup::query()->orderBy('name')->limit(200)->get(['id', 'name']),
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
}
