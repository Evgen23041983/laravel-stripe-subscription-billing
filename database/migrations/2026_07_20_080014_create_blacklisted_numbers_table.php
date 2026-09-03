<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\BlackListRepository),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blacklisted_numbers')) {
            return;
        }

        Schema::create('blacklisted_numbers', function (Blueprint $table) {
            $table->id();
            $table->string('msisdn')->nullable();
            $table->boolean('is_blocked')->default(1);
            $table->string('billing_type')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blacklisted_numbers');
    }
};
