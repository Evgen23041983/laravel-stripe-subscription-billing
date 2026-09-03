<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\SessionClickIdRepository),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('session_click_ids')) {
            return;
        }

        Schema::create('session_click_ids', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->nullable();
            $table->text('description')->nullable();
            $table->string('click_id')->nullable();
            $table->string('email')->nullable();
            $table->string('user_ip')->nullable();
            $table->string('service')->nullable();
            $table->dateTime('time')->nullable();
            $table->string('pin')->nullable();
            $table->text('description_pin')->nullable();
            $table->boolean('disable_postback')->default(0);
            $table->string('msisdn')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_click_ids');
    }
};
