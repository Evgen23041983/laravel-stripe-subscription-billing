<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * partners.is_active already exists but governs the whole partner row
 * (used by findByApiKey/findById). This adds a separate switch just for
 * the api_key itself, so it can be revoked (e.g. via a direct UPDATE,
 * mirroring lumora_api_keys.is_active) without deactivating the
 * partner row wholesale — PartnerHashService::createApi()'s rotation
 * re-enables it on every successful call.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partners')) {
            return;
        }

        if (! Schema::hasColumn('partners', 'api_key_active')) {
            Schema::table('partners', function (Blueprint $table) {
                $table->boolean('api_key_active')->default(true)->after('api_key');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('partners')) {
            return;
        }

        if (Schema::hasColumn('partners', 'api_key_active')) {
            Schema::table('partners', function (Blueprint $table) {
                $table->dropColumn('api_key_active');
            });
        }
    }
};
