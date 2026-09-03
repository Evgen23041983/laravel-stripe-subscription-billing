<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MessageTypeSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('message_types')->updateOrInsert(['name' => 'stripe_charge']);
    }
}
