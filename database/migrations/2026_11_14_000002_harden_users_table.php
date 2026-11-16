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
        // 1. Backfill any existing records without role/status
        DB::table('users')->whereNull('role')->update(['role' => 'owner']);
        DB::table('users')->whereNull('status')->update(['status' => 'active']);

        // 2. Enforce NOT NULL and default values, add composite index
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('owner')->nullable(false)->change();
            $table->string('status', 20)->default('active')->nullable(false)->change();
            $table->index(['role', 'status'], 'users_role_status_index');
        });

        // 3. Add named CHECK constraints
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('admin', 'owner'))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_status CHECK (status IN ('active', 'inactive'))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_deactivation CHECK ((status = 'active' AND deactivation_reason IS NULL AND deactivated_at IS NULL) OR (status = 'inactive' AND deactivation_reason IS NOT NULL AND deactivated_at IS NOT NULL))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_deactivation");
        DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_status");
        DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_role");

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_status_index');
            $table->string('role', 20)->nullable()->default(null)->change();
            $table->string('status', 20)->nullable()->default(null)->change();
        });
    }
};
