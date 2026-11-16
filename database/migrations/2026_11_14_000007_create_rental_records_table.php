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
        Schema::create('rental_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->onDelete('restrict')->onUpdate('restrict');
            $table->foreignId('listing_id')->nullable()->constrained('listings')->onDelete('set null')->onUpdate('restrict');
            $table->string('equipment_name_snapshot', 150);
            $table->string('renter_name', 100);
            $table->string('renter_whatsapp', 30)->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('planned');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['owner_id', 'created_at'], 'rental_records_owner_id_created_at_index');
            $table->index(['listing_id'], 'rental_records_listing_id_index');
        });

        // Named CHECK constraints
        DB::statement("ALTER TABLE rental_records ADD CONSTRAINT chk_rental_status CHECK (status IN ('planned', 'ongoing', 'completed', 'cancelled'))");
        DB::statement("ALTER TABLE rental_records ADD CONSTRAINT chk_rental_dates CHECK (end_date >= start_date)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_records');
    }
};
