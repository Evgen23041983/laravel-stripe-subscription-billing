<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\ServiceRepository),
 * not an authoritative schema dump. FK-like columns are plain nullable integers —
 * no constraints, since referential integrity of any restored data isn't verified.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('services')) {
            return;
        }

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('lp_name')->nullable();
            $table->unsignedBigInteger('id_registration_link')->nullable();
            $table->unsignedBigInteger('id_service_setup_data')->nullable();
            $table->unsignedBigInteger('id_service_code')->nullable();
            $table->unsignedBigInteger('id_business_number')->nullable();
            $table->unsignedBigInteger('id_keyword')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
