<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('employee')->after('email'); // super_admin | admin | employee
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('job_title')->nullable();
            $table->string('phone')->nullable();
            $table->string('avatar_path')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('team_read_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active', 'job_title', 'phone', 'avatar_path', 'must_change_password', 'last_seen_at', 'team_read_at']);
        });
    }
};
