<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The approved migrations contain MySQL-only ALTER TABLE statements that
 * cannot run on the SQLite test connection, so owner dashboard tests build
 * only the tables they need directly, mirroring the migrated schema.
 */
trait CreatesOwnerDashboardSchema
{
    use CreatesAuthSchema;

    protected function createOwnerDashboardSchema(): void
    {
        $this->createAuthSchema();

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description');
            $table->string('icon', 100);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('regions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id');
            $table->foreignId('category_id');
            $table->foreignId('region_id');
            $table->string('equipment_name', 150);
            $table->text('description');
            $table->string('condition', 20);
            $table->decimal('rental_price', 12, 2)->nullable();
            $table->string('rental_price_unit', 20)->nullable();
            $table->text('rental_terms')->nullable();
            $table->string('area_detail', 150);
            $table->string('status', 20);
            $table->string('suspended_from_status', 20)->nullable();
            $table->string('suspend_reason_category', 50)->nullable();
            $table->text('suspend_reason_details')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'created_at']);
            $table->index(['owner_id', 'status']);
        });

        Schema::create('rental_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id');
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->string('equipment_name_snapshot', 150);
            $table->string('renter_name', 100);
            $table->string('renter_whatsapp', 30)->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('planned');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'created_at']);
        });
    }
}
