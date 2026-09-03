<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a lookup column for the Lumora confirm-email flow: the frontend
 * only ever sees sha256(email) (embedded in the lumora.example redirect
 * URL), so get-lumora-email needs a way to resolve that hash back to
 * the original session_click_ids row.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('session_click_ids') || Schema::hasColumn('session_click_ids', 'email_hash')) {
            return;
        }

        Schema::table('session_click_ids', function (Blueprint $table) {
            $table->string('email_hash')->nullable()->index();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('session_click_ids') || ! Schema::hasColumn('session_click_ids', 'email_hash')) {
            return;
        }

        Schema::table('session_click_ids', function (Blueprint $table) {
            $table->dropColumn('email_hash');
        });
    }
};
