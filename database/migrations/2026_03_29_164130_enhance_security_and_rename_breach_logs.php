<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('breach_logs', 'security_incidents');

        Schema::table('licenses', function (Blueprint $table) {
            $table->string('hwid_lock')->nullable()->after('ip_lock');
            $table->string('status')->default('active')->after('is_active');
            $table->integer('mismatch_count')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropColumn(['hwid_lock', 'status', 'mismatch_count']);
        });

        Schema::rename('security_incidents', 'breach_logs');
    }
};
