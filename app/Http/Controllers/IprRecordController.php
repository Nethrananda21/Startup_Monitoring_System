<?php

namespace App\Http\Controllers;

use App\Models\IprRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IprRecordController extends Controller
{
    public function index(Request $request): View
    {
        $query = IprRecord::query()->with('dataSource')->latest('last_seen_at');

        if ($type = $request->string('type')->trim()->value()) {
            $query->where('ipr_type', $type);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('applicant', 'like', "%{$search}%")
                    ->orWhere('application_number', 'like', "%{$search}%");
            });
        }

        return view('ipr.index', [
            'records' => $query->paginate(20)->withQueryString(),
            'types' => IprRecord::query()->select('ipr_type')->distinct()->pluck('ipr_type')->filter()->values(),
            'search' => $request->string('search')->value(),
            'selectedType' => $request->string('type')->value(),
        ]);
    }
}
