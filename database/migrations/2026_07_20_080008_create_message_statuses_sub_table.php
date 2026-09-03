<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LOW CONFIDENCE — only one reference found in the codebase (getMesaageStatusSub).
 * Best-effort mirror of message_statuses' shape, not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('message_statuses_sub')) {
            return;
        }

        Schema::create('message_statuses_sub', function (Blueprint $table) {
            $table->id();
            $table->string('status')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_statuses_sub');
    }
};
