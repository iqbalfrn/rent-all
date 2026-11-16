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
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 20)->nullable()->unique()->after('id');
            $table->string('full_name', 100)->nullable()->after('name');
            $table->string('role', 20)->nullable()->after('full_name');
            $table->string('status', 20)->nullable()->after('role');
            $table->text('deactivation_reason')->nullable()->after('status');
            $table->timestamp('deactivated_at')->nullable()->after('deactivation_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username',
                'full_name',
                'role',
                'status',
                'deactivation_reason',
                'deactivated_at',
            ]);
        });
    }
};
