<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->string('hwid_lock')->nullable()->after('ip_lock');
            $table->integer('mismatch_count')->default(0)->after('is_active');
        });

        Schema::table('breach_logs', function (Blueprint $table) {
            $table->string('attempted_hwid')->nullable()->after('attempted_domain');
        });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropColumn(['hwid_lock', 'mismatch_count']);
        });

        Schema::table('breach_logs', function (Blueprint $table) {
            $table->dropColumn('attempted_hwid');
        });
    }
};
