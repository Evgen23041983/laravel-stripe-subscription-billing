<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('partner_hashes', function (Blueprint $table) {
            $table->id();
            $table->string('hash')->unique();
            $table->foreignId('partner_id')->constrained('partners');
            $table->foreignId('company_id')->constrained('companies');
            $table->string('service');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_hashes');
    }
};
