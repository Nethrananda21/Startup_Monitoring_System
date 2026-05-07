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
    public function index(): View
    {
        return view('grants.index', [
            'grants' => GrantAllocation::query()
                ->with('startup')
                ->latest()
                ->paginate(20),
            'totalApproved' => GrantAllocation::query()->whereIn('status', ['approved', 'disbursed'])->sum('amount'),
            'startups' => Startup::query()->orderBy('name')->limit(200)->get(['id', 'name']),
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
}
