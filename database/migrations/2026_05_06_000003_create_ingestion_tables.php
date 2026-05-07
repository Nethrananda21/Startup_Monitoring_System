<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('category')->index();
            $table->string('base_url');
            $table->text('source_url');
            $table->string('adapter');
            $table->boolean('is_active')->default(true);
            $table->boolean('requires_review')->default(false);
            $table->string('status')->default('pending')->index();
            $table->timestamp('last_successful_fetch_at')->nullable();
            $table->timestamp('last_failed_fetch_at')->nullable();
            $table->text('last_error')->nullable();
            $table->unsignedInteger('last_record_count')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('ingestion_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('running')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('items_discovered')->default(0);
            $table->unsignedInteger('items_stored')->default(0);
            $table->text('error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('raw_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingestion_run_id')->constrained()->cascadeOnDelete();
            $table->string('record_type')->index();
            $table->string('external_id')->nullable();
            $table->text('source_url')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->string('content_hash', 64)->index();
            $table->json('payload');
            $table->json('normalized_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_records');
        Schema::dropIfExists('ingestion_runs');
        Schema::dropIfExists('data_sources');
    }
};
