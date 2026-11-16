<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->onDelete('set null')->onUpdate('restrict');
            $table->string('actor_username', 20);
            $table->string('actor_role', 20);
            $table->string('action', 100);
            $table->string('target_type', 100)->nullable();
            $table->unsignedBigInteger('target_id')->nullable(); // No FK by design
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent(); // No updated_at by design

            // Indexes
            $table->index(['created_at'], 'audit_logs_created_at_index');
            $table->index(['actor_id', 'created_at'], 'audit_logs_actor_id_created_at_index');
            $table->index(['action', 'created_at'], 'audit_logs_action_created_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
