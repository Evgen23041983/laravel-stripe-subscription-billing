<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\DeliveryChargeSMSRepository)
 * — same shape as delivery_charge_smses_sbs minus alias/content_stop, which this table
 * never references. Not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('delivery_charge_smses_ot')) {
            return;
        }

        Schema::create('delivery_charge_smses_ot', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_service')->nullable();
            $table->unsignedBigInteger('id_command')->nullable();
            $table->string('message_id')->nullable();
            $table->string('session_id')->nullable();
            $table->string('msisdn')->nullable();
            $table->text('content')->nullable();
            $table->unsignedBigInteger('id_operator_code')->nullable();
            $table->unsignedBigInteger('id_user_flag')->nullable();
            $table->dateTime('subscription_time')->nullable();
            $table->dateTime('last_send_sms_time')->nullable();
            $table->dateTime('unsubscription_time')->nullable();
            $table->boolean('is_unsubscribed')->default(0);
            $table->unsignedBigInteger('id_click_id')->nullable()->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_charge_smses_ot');
    }
};
