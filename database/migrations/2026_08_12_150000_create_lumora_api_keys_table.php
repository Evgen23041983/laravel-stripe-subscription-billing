<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Backs App\Http\Middleware\LumoraApiKeyAuth — moves the per-partner
 * (affnet / lumora_app) API keys out of .env so they can be rotated
 * or revoked without a redeploy. Multiple active rows per partner are
 * allowed (an overlap window while rotating); is_active=false revokes a
 * key without deleting the audit trail (last_used_at, created_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lumora_api_keys')) {
            return;
        }

        Schema::create('lumora_api_keys', function (Blueprint $table) {
            $table->id();
            $table->string('partner');
            $table->string('api_key')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['partner', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lumora_api_keys');
    }
};
