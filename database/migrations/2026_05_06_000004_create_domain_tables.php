<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('startups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('data_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id')->nullable();
            $table->string('name');
            $table->string('dpiit_number')->nullable()->index();
            $table->string('registration_number')->nullable()->index();
            $table->string('entity_type')->nullable();
            $table->string('industry')->nullable()->index();
            $table->string('sector')->nullable()->index();
            $table->string('stage')->nullable()->index();
            $table->string('state')->nullable()->index();
            $table->string('district')->nullable()->index();
            $table->string('city')->nullable()->index();
            $table->date('recognition_date')->nullable();
            $table->unsignedSmallInteger('incorporation_year')->nullable();
            $table->unsignedInteger('employees_count')->nullable();
            $table->string('status')->default('observed')->index();
            $table->text('source_url')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['data_source_id', 'external_id']);
        });

        Schema::create('startup_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('data_source_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('startup_id')->nullable()->constrained()->nullOnDelete();
            $table->string('metric_key')->index();
            $table->string('metric_label');
            $table->decimal('metric_value', 18, 2);
            $table->string('unit')->default('count');
            $table->string('period')->nullable()->index();
            $table->string('state')->nullable()->index();
            $table->string('sector')->nullable()->index();
            $table->string('industry')->nullable()->index();
            $table->text('source_url')->nullable();
            $table->timestamp('observed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['data_source_id', 'metric_key', 'period', 'state', 'sector', 'industry'], 'startup_metrics_identity_unique');
        });

        Schema::create('ipr_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('data_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id')->nullable();
            $table->string('ipr_type')->index();
            $table->string('application_number')->nullable()->index();
            $table->text('title')->nullable();
            $table->string('applicant')->nullable()->index();
            $table->date('filing_date')->nullable();
            $table->string('status')->nullable()->index();
            $table->string('jurisdiction')->default('IN');
            $table->text('source_url')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['data_source_id', 'external_id']);
        });

        Schema::create('innovation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('data_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id')->nullable();
            $table->text('title');
            $table->string('category')->nullable()->index();
            $table->string('organization')->nullable()->index();
            $table->string('state')->nullable()->index();
            $table->text('summary')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->text('source_url')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['data_source_id', 'external_id']);
        });

        Schema::create('milestones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('startup_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('status')->default('pending')->index();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('owner_department')->nullable()->index();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('startup_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_type')->index();
            $table->string('original_name');
            $table->string('storage_disk');
            $table->string('storage_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64)->index();
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('active')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('grant_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('startup_id')->nullable()->constrained()->nullOnDelete();
            $table->string('scheme_name')->index();
            $table->decimal('amount', 18, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('status')->default('proposed')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->string('department')->nullable()->index();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grant_allocations');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('innovation_items');
        Schema::dropIfExists('ipr_records');
        Schema::dropIfExists('startup_metrics');
        Schema::dropIfExists('startups');
    }
};
