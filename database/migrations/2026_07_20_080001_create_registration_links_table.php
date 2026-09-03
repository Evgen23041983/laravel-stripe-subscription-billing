<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\ServiceRepository),
 * not an authoritative schema dump. Guarded so it's a no-op if the table already
 * exists (e.g. restored from a DB dump).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('registration_links')) {
            return;
        }

        Schema::create('registration_links', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_links');
    }
};
