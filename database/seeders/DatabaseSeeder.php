<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 3 categories, each with 5 products
        Category::factory()
            ->count(3)
            ->has(Product::factory()->count(5))
            ->create();
    }
}
