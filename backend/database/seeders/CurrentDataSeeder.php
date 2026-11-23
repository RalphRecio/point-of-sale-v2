<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Real shop data exported from the database on 2026-11-23 (database/seeders/data/*.json).
// users.json holds real emails and password hashes, so it is git-ignored; without it the demo users are seeded instead.
class CurrentDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $load = fn (string $name) => array_map(
            fn ($row) => $row + ['created_at' => $now, 'updated_at' => $now],
            json_decode(file_get_contents(database_path("seeders/data/$name.json")), true)
        );

        DB::transaction(function () use ($load) {
            DB::table('classification')->insert($load('classification'));

            foreach (array_chunk($load('products'), 200) as $chunk) {
                DB::table('products')->insert($chunk);
            }

            if (file_exists(database_path('seeders/data/users.json'))) {
                DB::table('users')->insert($load('users'));
            } else {
                $this->call(UserSeeder::class);
            }
        });
    }
}
