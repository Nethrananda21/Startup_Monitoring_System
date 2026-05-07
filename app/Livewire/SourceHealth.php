<?php

namespace App\Livewire;

use App\Models\DataSource;
use Livewire\Component;

class SourceHealth extends Component
{
    public function render()
    {
        return view('livewire.source-health', [
            'sources' => DataSource::query()->orderBy('name')->get(),
        ]);
    }
}
