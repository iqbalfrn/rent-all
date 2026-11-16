<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The approved migrations contain MySQL-only ALTER TABLE statements that
 * cannot run on the SQLite test connection, so auth feature tests build
 * the auth tables directly, mirroring the migrated schema.
 */
trait CreatesAuthSchema
{
    protected function createAuthSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 20)->nullable()->unique();
            $table->string('name');
            $table->string('full_name', 100)->nullable();
            $table->string('role', 20)->default('owner');
            $table->string('status', 20)->default('active');
            $table->text('deactivation_reason')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->text('address')->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }
}
