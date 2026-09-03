<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * pub_id and lp_url already exist on the real prod partner_hashes table
 * (added by hand at some point, outside the migration system —
 * PartnerHashRepository::createHash()/findActiveHash()/findById() have
 * always read/written them) but no migration ever created them, so a
 * fresh database (e.g. the SQLite :memory: test DB) doesn't have them.
 * Discovered because PartnerHashCreateApiTest is the first test to
 * actually INSERT into partner_hashes rather than just SELECT from it.
 * This brings migrations back in sync with the real schema; on prod,
 * where the columns already exist, this migration is a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partner_hashes')) {
            return;
        }

        Schema::table('partner_hashes', function (Blueprint $table) {
            if (! Schema::hasColumn('partner_hashes', 'pub_id')) {
                $table->unsignedInteger('pub_id')->nullable()->after('partner_id');
            }
            if (! Schema::hasColumn('partner_hashes', 'lp_url')) {
                $table->string('lp_url', 256)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('partner_hashes')) {
            return;
        }

        Schema::table('partner_hashes', function (Blueprint $table) {
            if (Schema::hasColumn('partner_hashes', 'pub_id')) {
                $table->dropColumn('pub_id');
            }
            if (Schema::hasColumn('partner_hashes', 'lp_url')) {
                $table->dropColumn('lp_url');
            }
        });
    }
};
