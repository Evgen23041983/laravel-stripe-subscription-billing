<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\DeliveryReportsRepository)
 * — same shape as delivery_reports_ot. Not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('delivery_reports_sbs')) {
            return;
        }

        Schema::create('delivery_reports_sbs', function (Blueprint $table) {
            $table->id();
            $table->string('command')->nullable();
            $table->string('message_id')->nullable();
            $table->string('msisdn')->nullable();
            $table->string('session_id')->nullable();
            $table->string('message_ref')->nullable();
            $table->string('business_number')->nullable();
            $table->string('message_status')->nullable();
            $table->string('message_status_text')->nullable();
            $table->dateTime('time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_reports_sbs');
    }
};
