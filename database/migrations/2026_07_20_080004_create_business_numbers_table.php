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
        if (Schema::hasTable('business_numbers')) {
            return;
        }

        Schema::create('business_numbers', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_numbers');
    }
};
