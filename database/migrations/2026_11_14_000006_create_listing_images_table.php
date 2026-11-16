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
        Schema::create('listing_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->onDelete('cascade')->onUpdate('restrict');
            $table->string('image_path', 255);
            $table->string('mime_type', 50);
            $table->unsignedBigInteger('file_size');
            $table->unsignedTinyInteger('sort_order');
            $table->timestamps();

            $table->unique(['listing_id', 'sort_order'], 'listing_images_listing_id_sort_order_unique');
        });

        DB::statement("ALTER TABLE listing_images ADD CONSTRAINT chk_image_sort_order CHECK (sort_order BETWEEN 1 AND 5)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listing_images');
    }
};
