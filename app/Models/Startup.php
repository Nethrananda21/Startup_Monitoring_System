<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Startup extends Model
{
    protected $fillable = [
        'data_source_id',
        'external_id',
        'name',
        'dpiit_number',
        'registration_number',
        'entity_type',
        'industry',
        'sector',
        'stage',
        'state',
        'district',
        'city',
        'recognition_date',
        'incorporation_year',
        'employees_count',
        'status',
        'source_url',
        'last_seen_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'recognition_date' => 'date',
            'last_seen_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(StartupMetric::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StartupDocument::class);
    }
}
