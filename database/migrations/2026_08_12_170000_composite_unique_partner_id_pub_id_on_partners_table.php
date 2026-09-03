<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A partner is now identified by (partner_id, pub_id), not partner_id
 * alone — the same partner_id with a different pub_id (affiliate_id) is a
 * distinct partner row (see PartnerHashService::createApi). The old
 * single-column unique constraint on partner_id would reject that second
 * row, so it's replaced with a composite unique constraint.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partners')) {
            return;
        }

        Schema::table('partners', function (Blueprint $table) {
            $table->dropUnique(['partner_id']);
            $table->unique(['partner_id', 'pub_id']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('partners')) {
            return;
        }

        Schema::table('partners', function (Blueprint $table) {
            $table->dropUnique(['partner_id', 'pub_id']);
            $table->unique('partner_id');
        });
    }
};
