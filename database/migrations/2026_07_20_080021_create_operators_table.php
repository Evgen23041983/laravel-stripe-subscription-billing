<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Best-effort reconstruction from code usage (App\Repositories\OperatorRepository).
 * Note: getOrCreateStripeOperatorId() writes a `type` string column instead of the
 * usual `id_operators_type` FK — inconsistent in the app code, kept here as nullable
 * so either insert path succeeds. Not an authoritative schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('operators')) {
            return;
        }

        Schema::create('operators', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->string('price')->nullable();
            $table->unsignedBigInteger('id_operators_type')->nullable();
            $table->string('type')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operators');
    }
};
