<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fixes a real double-send: /close-subscription sends the cancellation
 * e-mail immediately, and ReportService::handleStripeSubscriptionDeleted
 * sends it again as a webhook fallback. Both ran hasBeenSent() (a plain
 * SELECT) before either had finished markSent() (a separate INSERT) —
 * classic check-then-act race, confirmed in production: two rows for the
 * exact same email/type/subscription_id, one second apart.
 *
 * A unique index makes the "has this already been claimed" check atomic at
 * the database level instead of racing two separate queries.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lumora_email_log')) {
            return;
        }

        Schema::table('lumora_email_log', function (Blueprint $table) {
            $table->unique(['email', 'type', 'stripe_subscription_id'], 'lumora_email_log_unique_send');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lumora_email_log')) {
            return;
        }

        Schema::table('lumora_email_log', function (Blueprint $table) {
            $table->dropUnique('lumora_email_log_unique_send');
        });
    }
};
