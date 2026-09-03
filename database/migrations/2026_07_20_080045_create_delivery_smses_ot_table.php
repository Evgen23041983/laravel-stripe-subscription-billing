<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\DeliverySMSRepository),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('delivery_SMSes_ot')) {
            return;
        }

        Schema::create('delivery_SMSes_ot', function (Blueprint $table) {
            $table->id();
            $table->string('command')->nullable();
            $table->string('message_id')->nullable();
            $table->string('msisdn')->nullable();
            $table->string('business_number')->nullable();
            $table->string('keyword')->nullable();
            $table->text('content')->nullable();
            $table->string('operator_code')->nullable();
            $table->string('session_id')->nullable();
            $table->dateTime('time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_SMSes_ot');
    }
};
