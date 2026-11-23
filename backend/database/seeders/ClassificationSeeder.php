<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Classification;

class ClassificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $classifications = [
            [
                'description' => 'Milk',
                'code' => '',
                'color' => '#0000FF'
            ],
            [
                'description' => 'Adult Medicine',
                'code' => '',
                'color' => '#8B4513'
            ],
            [
                'description' => 'Kids Medicine',
                'code' => 'CLOT',
                'color' => '#FF69B4'
            ],
        ];

        foreach ($classifications as $classification) {
            Classification::create($classification);
        }
    }
}
