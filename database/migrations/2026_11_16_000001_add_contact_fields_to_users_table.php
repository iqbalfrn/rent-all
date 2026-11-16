<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive, forward-only contact fields for owner profiles.
     *
     * whatsapp_number stays nullable during the transition period so legacy
     * owners without a number are not broken; the mandatory-owner rule is
     * enforced by backend validation until every owner has completed it.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('address')->nullable();
            $table->string('whatsapp_number', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['address', 'whatsapp_number']);
        });
    }
};
