<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The affiliate landing page's email field is optional, and so is name —
 * captured in PinSubscribeService::addEmailLumora() and carried through
 * to Stripe (as the Customer's name) once getLumoraEmail() creates the
 * subscription, so every later Lumora e-mail (welcome, week-trial,
 * cancellation, lead recovery) can personalize its greeting.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('session_click_ids') || Schema::hasColumn('session_click_ids', 'name')) {
            return;
        }

        Schema::table('session_click_ids', function (Blueprint $table) {
            $table->string('name')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('session_click_ids') || ! Schema::hasColumn('session_click_ids', 'name')) {
            return;
        }

        Schema::table('session_click_ids', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};
