<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * partner_hashes.partner_id is renamed to id_partner to disambiguate it
 * from click_ids_log.partner_id / click_ids.partner_id, which despite the
 * identical column name actually store partner_hashes.id, not
 * partners.id (see PartnerHashRepository::findById doc comment). No FK
 * constraint exists on this column in prod, so this is a plain rename.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partner_hashes')) {
            return;
        }

        if (Schema::hasColumn('partner_hashes', 'partner_id') && ! Schema::hasColumn('partner_hashes', 'id_partner')) {
            Schema::table('partner_hashes', function (Blueprint $table) {
                $table->renameColumn('partner_id', 'id_partner');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('partner_hashes')) {
            return;
        }

        if (Schema::hasColumn('partner_hashes', 'id_partner') && ! Schema::hasColumn('partner_hashes', 'partner_id')) {
            Schema::table('partner_hashes', function (Blueprint $table) {
                $table->renameColumn('id_partner', 'partner_id');
            });
        }
    }
};
