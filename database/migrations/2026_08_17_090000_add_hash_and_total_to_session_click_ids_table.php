<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * hash and total are already written by
 * SessionClickIdRepository::createSessionClickId() (called from
 * PinSubscribeService::addEmailLumora() with the partner hash string
 * and sub4) but no migration ever created them on session_click_ids — same
 * situation as pub_id/lp_url on partner_hashes
 * (2026_08_12_150500_add_pub_id_and_lp_url_to_partner_hashes_table.php):
 * added by hand on prod, missing from a fresh/SQLite :memory: test DB.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('session_click_ids')) {
            return;
        }

        Schema::table('session_click_ids', function (Blueprint $table) {
            if (! Schema::hasColumn('session_click_ids', 'hash')) {
                $table->string('hash')->nullable();
            }
            if (! Schema::hasColumn('session_click_ids', 'total')) {
                $table->string('total')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('session_click_ids')) {
            return;
        }

        Schema::table('session_click_ids', function (Blueprint $table) {
            if (Schema::hasColumn('session_click_ids', 'hash')) {
                $table->dropColumn('hash');
            }
            if (Schema::hasColumn('session_click_ids', 'total')) {
                $table->dropColumn('total');
            }
        });
    }
};
