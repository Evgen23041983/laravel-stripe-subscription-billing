<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\DeliveryChargeSMSRepository),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('trial_delivery_charge_SMSes')) {
            return;
        }

        Schema::create('trial_delivery_charge_SMSes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_service')->nullable();
            $table->unsignedBigInteger('id_command')->nullable();
            $table->string('session_id')->nullable();
            $table->string('msisdn')->nullable();
            $table->unsignedBigInteger('id_operator_code')->nullable();
            $table->dateTime('subscription_time')->nullable();
            $table->dateTime('last_send_sms_time')->nullable();
            $table->boolean('is_unsubscribed')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trial_delivery_charge_SMSes');
    }
};
