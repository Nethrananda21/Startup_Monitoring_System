<?php

namespace App\Http\Controllers;

use App\Models\DataSource;
use App\Models\IngestionRun;
use Illuminate\View\View;

class IngestionHealthController extends Controller
{
    public function __invoke(): View
    {
        return view('ingestion.index', [
            'sources' => DataSource::query()->withCount('ingestionRuns')->orderBy('name')->get(),
            'runs' => IngestionRun::query()->with('dataSource')->latest()->paginate(20),
        ]);
    }
}
