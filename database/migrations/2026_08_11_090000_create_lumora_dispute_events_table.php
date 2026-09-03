<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit trail for Stripe dispute evidence on Lumora
 * subscriptions — never updated after insert, only ever read back when
 * assembling a chargeback response (customer_purchase_ip,
 * customer_email_address, customer_name, access_activity_log fields per
 * Stripe's dispute evidence API).
 *
 * event_type values written so far: 'registration' (addEmailLumora —
 * first contact, before any Stripe call), 'subscription_created'
 * (PinSubscribeService::createStripeSubscription — Stripe Subscription
 * actually created, not yet paid), 'payment_succeeded'
 * (ReportService::handleStripeInvoiceFirstPayment — the invoice.paid
 * webhook, i.e. the real moment money moved).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lumora_dispute_events')) {
            return;
        }

        Schema::create('lumora_dispute_events', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('event_type');
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->string('ip')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['email']);
            $table->index(['stripe_customer_id']);
            $table->index(['stripe_subscription_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lumora_dispute_events');
    }
};
