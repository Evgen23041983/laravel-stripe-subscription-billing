<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\ServiceRepository),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_setup_data')) {
            return;
        }

        Schema::create('service_setup_data', function (Blueprint $table) {
            $table->id();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_setup_data');
    }
};
