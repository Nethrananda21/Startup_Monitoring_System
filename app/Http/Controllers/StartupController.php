<?php

namespace App\Http\Controllers;

use App\Models\Startup;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StartupController extends Controller
{
    public function index(Request $request): View
    {
        $query = Startup::query()->with('dataSource')->latest('last_seen_at');

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('dpiit_number', 'like', "%{$search}%")
                    ->orWhere('sector', 'like', "%{$search}%")
                    ->orWhere('state', 'like', "%{$search}%");
            });
        }

        return view('startups.index', [
            'startups' => $query->paginate(20)->withQueryString(),
            'search' => $request->string('search')->value(),
        ]);
    }

    public function show(Startup $startup): View
    {
        $startup->load(['dataSource', 'metrics', 'milestones', 'documents.uploader']);

        return view('startups.show', ['startup' => $startup]);
    }
}
