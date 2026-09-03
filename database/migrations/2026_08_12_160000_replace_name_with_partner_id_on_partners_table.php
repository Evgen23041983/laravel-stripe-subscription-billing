<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * partners.name (free-text display name) is replaced with partners.partner_id
 * (the external identifier a caller passes to POST /create_api to look up or
 * self-provision a partner). Existing rows are backfilled with their own
 * internal `id` as `partner_id`, since that's the value callers were already
 * using successfully before this change — partners.id itself keeps its role
 * as the FK target for partner_hashes.partner_id / campaigns.partner_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partners')) {
            return;
        }

        if (! Schema::hasColumn('partners', 'partner_id')) {
            Schema::table('partners', function (Blueprint $table) {
                $table->string('partner_id')->nullable()->after('id');
            });

            DB::table('partners')->whereNull('partner_id')->update([
                'partner_id' => DB::raw('id'),
            ]);

            Schema::table('partners', function (Blueprint $table) {
                $table->unique('partner_id');
            });
        }

        if (Schema::hasColumn('partners', 'name')) {
            Schema::table('partners', function (Blueprint $table) {
                $table->dropColumn('name');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('partners')) {
            return;
        }

        if (! Schema::hasColumn('partners', 'name')) {
            Schema::table('partners', function (Blueprint $table) {
                $table->string('name')->nullable()->after('id');
            });
        }

        if (Schema::hasColumn('partners', 'partner_id')) {
            Schema::table('partners', function (Blueprint $table) {
                $table->dropUnique(['partner_id']);
                $table->dropColumn('partner_id');
            });
        }
    }
};
