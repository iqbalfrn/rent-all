<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('listings')) {
            Schema::create('listings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('owner_id')->constrained('users')->onDelete('restrict')->onUpdate('restrict');
                $table->foreignId('category_id')->constrained('categories')->onDelete('restrict')->onUpdate('restrict');
                $table->foreignId('region_id')->constrained('regions')->onDelete('restrict')->onUpdate('restrict');
                $table->string('equipment_name', 150);
                $table->text('description');
                $table->string('condition', 20);
                $table->decimal('rental_price', 12, 2)->nullable();
                $table->string('rental_price_unit', 20)->nullable();
                $table->text('rental_terms')->nullable();
                $table->string('area_detail', 150);
                $table->string('status', 20); // No default by design
                $table->string('suspended_from_status', 20)->nullable();
                $table->string('suspend_reason_category', 50)->nullable();
                $table->text('suspend_reason_details')->nullable();
                $table->timestamps();

                // Indexes
                $table->index(['owner_id', 'created_at'], 'listings_owner_id_created_at_index');
                $table->index(['status', 'created_at'], 'listings_status_created_at_index');
                $table->index(['category_id', 'status', 'created_at'], 'listings_category_id_status_created_at_index');
                $table->index(['region_id', 'status', 'created_at'], 'listings_region_id_status_created_at_index');
                $table->index(['owner_id', 'status'], 'listings_owner_id_status_index');
            });
        }

        $this->addConstraintIfNotExists(
            'listings',
            'chk_listings_status',
            "ALTER TABLE listings ADD CONSTRAINT chk_listings_status CHECK (status IN ('published', 'unavailable', 'archived', 'suspended'))"
        );

        $this->addConstraintIfNotExists(
            'listings',
            'chk_listings_condition',
            "ALTER TABLE listings ADD CONSTRAINT chk_listings_condition CHECK (`condition` IN ('good', 'minor_defect', 'major_defect'))"
        );

        $this->addConstraintIfNotExists(
            'listings',
            'chk_listings_price',
            "ALTER TABLE listings ADD CONSTRAINT chk_listings_price CHECK (rental_price IS NULL OR rental_price >= 0)"
        );

        $this->addConstraintIfNotExists(
            'listings',
            'chk_listings_price_unit',
            "ALTER TABLE listings ADD CONSTRAINT chk_listings_price_unit CHECK ((rental_price IS NULL AND rental_price_unit IS NULL) OR (rental_price IS NOT NULL AND rental_price_unit IS NOT NULL))"
        );

        $this->addConstraintIfNotExists(
            'listings',
            'chk_listings_suspended',
            "ALTER TABLE listings ADD CONSTRAINT chk_listings_suspended CHECK (
                (
                    status = 'suspended'
                    AND suspended_from_status IS NOT NULL
                    AND suspended_from_status IN ('published', 'unavailable')
                    AND suspend_reason_category IS NOT NULL
                )
                OR
                (
                    status <> 'suspended'
                    AND suspended_from_status IS NULL
                    AND suspend_reason_category IS NULL
                    AND suspend_reason_details IS NULL
                )
            )"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }

    /**
     * Add constraint only if it does not already exist.
     */
    private function addConstraintIfNotExists(string $table, string $constraintName, string $sql): void
    {
        $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $constraintName)
            ->exists();

        if (!$exists) {
            DB::statement($sql);
        }
    }
};
