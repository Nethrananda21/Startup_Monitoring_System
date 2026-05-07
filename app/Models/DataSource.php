<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataSource extends Model
{
    protected $fillable = [
        'key',
        'name',
        'category',
        'base_url',
        'source_url',
        'adapter',
        'is_active',
        'requires_review',
        'status',
        'last_successful_fetch_at',
        'last_failed_fetch_at',
        'last_error',
        'last_record_count',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'requires_review' => 'boolean',
            'last_successful_fetch_at' => 'datetime',
            'last_failed_fetch_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function ingestionRuns(): HasMany
    {
        return $this->hasMany(IngestionRun::class);
    }
}
