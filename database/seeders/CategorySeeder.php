<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Vehicles', 'slug' => 'vehicles'],
            ['name' => 'Electronics', 'slug' => 'electronics'],
            ['name' => 'Property', 'slug' => 'property'],
            ['name' => 'Services', 'slug' => 'services'],
            ['name' => 'Jobs', 'slug' => 'jobs'],
            ['name' => 'Pets', 'slug' => 'pets'],
            ['name' => 'Other', 'slug' => 'other'],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug']],
                ['name' => $cat['name']]
            );
        }
    }
}
