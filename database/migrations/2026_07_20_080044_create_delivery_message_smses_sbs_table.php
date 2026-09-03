<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\DeliveryMessageSMSRepository)
 * — same shape as delivery_message_smses_ot plus amount/welcome_charge. Not an
 * authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('delivery_message_smses_sbs')) {
            return;
        }

        Schema::create('delivery_message_smses_sbs', function (Blueprint $table) {
            $table->id();
            $table->string('message_id')->nullable();
            $table->string('session_id')->nullable();
            $table->unsignedBigInteger('id_message_status')->nullable();
            $table->unsignedBigInteger('id_message_type')->nullable();
            $table->dateTime('addition_time')->nullable();
            $table->dateTime('local_time')->nullable();
            $table->string('amount')->nullable();
            $table->string('welcome_charge')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_message_smses_sbs');
    }
};
