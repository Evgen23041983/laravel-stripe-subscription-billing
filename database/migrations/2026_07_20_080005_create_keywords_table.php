<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\ServiceRepository,
 * App\Repositories\PartnerSetupRepository), not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('keywords')) {
            return;
        }

        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('stop_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};
