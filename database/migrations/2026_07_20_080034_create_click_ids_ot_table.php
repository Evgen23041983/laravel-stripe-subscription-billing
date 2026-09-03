<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\ClickIdRepository::
 * checkPostBackByClickId/updateOsClickId/getDoubleConversion), not an authoritative
 * schema dump. Only the columns those methods actually touch are known.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('click_ids_ot')) {
            return;
        }

        Schema::create('click_ids_ot', function (Blueprint $table) {
            $table->id();
            $table->string('core_click_id')->nullable()->index();
            $table->string('binom_click_id')->nullable();
            $table->string('partner_click_id')->nullable();
            $table->boolean('is_pb_sent')->default(0);
            $table->string('os')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('click_ids_ot');
    }
};
