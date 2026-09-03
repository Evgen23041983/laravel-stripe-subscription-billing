<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\ClickIdRepository) —
 * the richer sibling of click_ids_log used for postback/rebilling. Not an
 * authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('click_ids')) {
            return;
        }

        Schema::create('click_ids', function (Blueprint $table) {
            $table->id();
            $table->string('core_click_id')->nullable()->index();
            $table->string('binom_click_id')->nullable();
            $table->string('partner_click_id')->nullable();
            $table->unsignedBigInteger('partner_id')->nullable();
            $table->string('pub_id')->nullable();
            $table->string('source_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->dateTime('come_in_time')->nullable();
            $table->dateTime('register_time')->nullable();
            $table->string('sub_1')->nullable();
            $table->string('sub_2')->nullable();
            $table->string('sub_3')->nullable();
            $table->string('sub_4')->nullable();
            $table->string('sub_5')->nullable();
            $table->string('sub_6')->nullable();
            $table->boolean('is_api')->default(0);
            $table->boolean('is_pb_sent')->default(0);
            $table->string('rate')->nullable();
            $table->boolean('disable_postback')->default(0);
            $table->string('os')->nullable();
            $table->unsignedBigInteger('id_user_agent')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('click_ids');
    }
};
