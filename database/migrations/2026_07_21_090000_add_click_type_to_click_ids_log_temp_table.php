<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * click_ids_log_temp is written to by two different code paths with different
 * column sets: ClickIdRepository::insertClickLogTemp() (batch copy from
 * click_ids_log) and ClickIdRepository::createClickIdAPITemp() (same insert
 * shape as createClickIdAPI(), which writes click_type). The original
 * 2026_07_20_080032 migration only accounted for the first path and missed
 * click_type, causing SQLSTATE[42S22] on inserts from createClickIdAPITemp().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('click_ids_log_temp') || Schema::hasColumn('click_ids_log_temp', 'click_type')) {
            return;
        }

        Schema::table('click_ids_log_temp', function (Blueprint $table) {
            $table->integer('click_type')->nullable()->default(0);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('click_ids_log_temp') || !Schema::hasColumn('click_ids_log_temp', 'click_type')) {
            return;
        }

        Schema::table('click_ids_log_temp', function (Blueprint $table) {
            $table->dropColumn('click_type');
        });
    }
};
