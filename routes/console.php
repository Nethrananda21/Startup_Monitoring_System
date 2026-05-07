<?php

use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Command\Command;

Artisan::command('ingestion:status', function (): int {
    $sources = App\Models\DataSource::query()->orderBy('name')->get();

    $sources->each(function (App\Models\DataSource $source): void {
        $this->line(sprintf(
            '%s [%s] last_success=%s last_failure=%s records=%s',
            $source->name,
            $source->status,
            optional($source->last_successful_fetch_at)->toDateTimeString() ?? 'never',
            optional($source->last_failed_fetch_at)->toDateTimeString() ?? 'never',
            $source->last_record_count ?? 0,
        ));
    });

    return Command::SUCCESS;
})->purpose('Print ingestion source health.');
