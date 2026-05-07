<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StartupMetric extends Model
{
    protected $fillable = [
        'data_source_id',
        'startup_id',
        'metric_key',
        'metric_label',
        'metric_value',
        'unit',
        'period',
        'state',
        'sector',
        'industry',
        'source_url',
        'observed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metric_value' => 'decimal:2',
            'observed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function startup(): BelongsTo
    {
        return $this->belongsTo(Startup::class);
    }
}
