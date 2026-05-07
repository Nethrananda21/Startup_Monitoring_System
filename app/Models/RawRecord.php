<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RawRecord extends Model
{
    protected $fillable = [
        'data_source_id',
        'ingestion_run_id',
        'record_type',
        'external_id',
        'source_url',
        'fetched_at',
        'content_hash',
        'payload',
        'normalized_payload',
    ];

    protected function casts(): array
    {
        return [
            'fetched_at' => 'datetime',
            'payload' => 'array',
            'normalized_payload' => 'array',
        ];
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function ingestionRun(): BelongsTo
    {
        return $this->belongsTo(IngestionRun::class);
    }
}
