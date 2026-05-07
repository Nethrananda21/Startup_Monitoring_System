<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IprRecord extends Model
{
    protected $fillable = [
        'data_source_id',
        'external_id',
        'ipr_type',
        'application_number',
        'title',
        'applicant',
        'filing_date',
        'status',
        'jurisdiction',
        'source_url',
        'last_seen_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'filing_date' => 'date',
            'last_seen_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }
}
