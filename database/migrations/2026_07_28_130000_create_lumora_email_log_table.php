<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks which Lumora transactional emails (cancellation, week-trial,
 * welcome full access, lead recovery) have already been sent to a given
 * email, so the daily trial-ending job and the delayed lead-recovery job
 * don't send duplicates if they run more than once for the same event.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lumora_email_log')) {
            return;
        }

        Schema::create('lumora_email_log', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('type');
            $table->string('stripe_subscription_id')->nullable();
            $table->timestamps();

            $table->index(['email', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lumora_email_log');
    }
};
