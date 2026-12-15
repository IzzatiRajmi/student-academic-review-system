<?php

namespace Database\Seeders;

use App\Models\ReviewCategory;
use Illuminate\Database\Seeder;

class ReviewCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Course Grade Re-check',
            'Incomplete or Missing Result',
            'Academic Administrative Decision',
        ] as $name) {
            ReviewCategory::firstOrCreate(['name' => $name]);
        }
    }
}
