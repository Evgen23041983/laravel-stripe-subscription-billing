<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Лендінг передає план ('trial' | 'premium') у addEmailLumora() —
 * зберігаємо його тут, щоб getLumoraEmail() пізніше знав, яку Stripe
 * Subscription (з trial_period_days чи без) створювати в
 * PinSubscribeService::createStripeSubscription().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('session_click_ids') || Schema::hasColumn('session_click_ids', 'plan')) {
            return;
        }

        Schema::table('session_click_ids', function (Blueprint $table) {
            $table->string('plan')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('session_click_ids') || ! Schema::hasColumn('session_click_ids', 'plan')) {
            return;
        }

        Schema::table('session_click_ids', function (Blueprint $table) {
            $table->dropColumn('plan');
        });
    }
};
