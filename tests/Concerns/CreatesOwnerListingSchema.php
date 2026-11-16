<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Composes the owner dashboard SQLite schema and adds only the listing_images
 * and audit_logs tables needed for listing CRUD tests, mirroring the migrated
 * schema. MySQL-only CHECK constraints are enforced by the application layer.
 */
trait CreatesOwnerListingSchema
{
    use CreatesOwnerDashboardSchema;

    protected function createOwnerListingSchema(): void
    {
        $this->createOwnerDashboardSchema();

        Schema::create('listing_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->string('image_path', 255);
            $table->string('mime_type', 50);
            $table->unsignedBigInteger('file_size');
            $table->unsignedTinyInteger('sort_order');
            $table->timestamps();

            $table->unique(['listing_id', 'sort_order']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_username', 20);
            $table->string('actor_role', 20);
            $table->string('action', 100);
            $table->string('target_type', 100)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['created_at']);
            $table->index(['actor_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }
}
