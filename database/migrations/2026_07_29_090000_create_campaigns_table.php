<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Backs POST /create_api (PartnerHashController::createApi): given an
 * existing partner_id plus campaign details (aggregator, geo,
 * billing_model, service, affiliate_id, lp_url, status, is_rotator), issues
 * a fresh hash + api_key pair for that campaign and returns campaign_id.
 *
 * Not partner_hashes: that table requires a company_id, which this payload
 * doesn't carry, and conflates "hash for the confirm-email-generation
 * partner flow" with what's really a distinct campaign-registration concept.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaigns')) {
            return;
        }

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('hash')->unique();
            $table->string('api_key')->unique();
            $table->foreignId('partner_id')->constrained('partners');
            $table->string('service')->nullable();
            $table->string('aggregator')->nullable();
            $table->string('geo')->nullable();
            $table->string('billing_model')->nullable();
            $table->string('affiliate_id')->nullable();
            $table->string('lp_url')->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('is_rotator')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
