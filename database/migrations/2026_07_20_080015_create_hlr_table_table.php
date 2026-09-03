<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Library\TMTAPI::saveCarrierToDB,
 * App\Repositories\ClickIdRepository::createHlrTable/loadHLRData/getCountInputMsisdn),
 * not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hlr_table')) {
            return;
        }

        Schema::create('hlr_table', function (Blueprint $table) {
            $table->id();
            $table->string('msisdn')->nullable();
            $table->integer('status')->nullable();
            $table->string('status_message')->nullable();
            $table->string('mcc')->nullable();
            $table->string('mnc')->nullable();
            $table->string('operator_name')->nullable();
            $table->string('spid')->nullable();
            $table->dateTime('day_time')->nullable();
            $table->string('pub_id')->nullable();
            $table->unsignedBigInteger('partner_id')->nullable();
            $table->string('sub_1')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hlr_table');
    }
};
