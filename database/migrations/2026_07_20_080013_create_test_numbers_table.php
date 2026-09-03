<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LOW CONFIDENCE — only ever read (msisdn), never inserted into, in this codebase.
 * Best-effort reconstruction, not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('test_numbers')) {
            return;
        }

        Schema::create('test_numbers', function (Blueprint $table) {
            $table->id();
            $table->string('msisdn')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_numbers');
    }
};
