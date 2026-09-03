<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\UserFlagRepository),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_flags')) {
            return;
        }

        Schema::create('user_flags', function (Blueprint $table) {
            $table->id();
            $table->string('unique_id')->nullable();
            $table->boolean('is_active')->default(1);
            $table->boolean('is_registered')->default(0);
            $table->dateTime('registration_time')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_flags');
    }
};
