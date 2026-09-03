<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\PartnerSetupRepository),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('partner_setups')) {
            return;
        }

        Schema::create('partner_setups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_service')->nullable();
            $table->string('pub_id')->nullable();
            $table->unsignedBigInteger('partner_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_setups');
    }
};
