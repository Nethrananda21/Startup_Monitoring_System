<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IngestionRun extends Model
{
    protected $fillable = [
        'data_source_id',
        'status',
        'started_at',
        'finished_at',
        'items_discovered',
        'items_stored',
        'error_message',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function rawRecords(): HasMany
    {
        return $this->hasMany(RawRecord::class);
    }
}
