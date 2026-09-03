<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\RebillRepository),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rebills')) {
            return;
        }

        Schema::create('rebills', function (Blueprint $table) {
            $table->id();
            $table->string('msisdn')->nullable();
            $table->string('message_id')->nullable();
            $table->string('session_id')->nullable();
            $table->unsignedBigInteger('id_message_status')->nullable();
            $table->string('amount')->nullable();
            $table->dateTime('rebill_time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rebills');
    }
};
