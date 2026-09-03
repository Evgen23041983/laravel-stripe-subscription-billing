<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MessageStatusSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['stripe_success', 'stripe_failed'] as $status) {
            DB::table('message_statuses')->updateOrInsert(['status' => $status]);
        }
    }
}
