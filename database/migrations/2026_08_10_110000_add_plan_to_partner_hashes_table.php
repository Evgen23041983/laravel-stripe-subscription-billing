<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Партнёрський хеш (partner_hashes) прив'язаний до конкретного
 * партнерського лендінгу — тепер і до конкретного Stripe-плану
 * ('trial' | 'premium'), який PartnerHashService::addEmailByHash() бере
 * звідси, а не з тіла запиту (лендінг про план нічого не знає).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partner_hashes') || Schema::hasColumn('partner_hashes', 'plan')) {
            return;
        }

        Schema::table('partner_hashes', function (Blueprint $table) {
            $table->string('plan')->nullable()->after('service');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('partner_hashes') || ! Schema::hasColumn('partner_hashes', 'plan')) {
            return;
        }

        Schema::table('partner_hashes', function (Blueprint $table) {
            $table->dropColumn('plan');
        });
    }
};
