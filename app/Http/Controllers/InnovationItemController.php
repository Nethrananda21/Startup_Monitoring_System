<?php

namespace App\Http\Controllers;

use App\Models\InnovationItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InnovationItemController extends Controller
{
    public function index(Request $request): View
    {
        $query = InnovationItem::query()->with('dataSource')->latest('last_seen_at');

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        return view('innovation.index', [
            'items' => $query->paginate(20)->withQueryString(),
            'search' => $request->string('search')->value(),
        ]);
    }
}
