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
        if (Schema::hasTable('service_messages')) {
            return;
        }

        Schema::create('service_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_service')->nullable();
            $table->text('service_message')->nullable();
            $table->unsignedBigInteger('id_message_type')->nullable();
            $table->integer('day_access')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_messages');
    }
};
