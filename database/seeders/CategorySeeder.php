<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        Category::insert([
            ['category_name' => 'Fiction', 'description' => 'Fiction books', 'status' => 'active'],
            ['category_name' => 'Non-Fiction', 'description' => 'Non-fiction books', 'status' => 'active'],
            ['category_name' => 'Science', 'description' => 'Science books', 'status' => 'active'],
            ['category_name' => 'History', 'description' => 'History books', 'status' => 'active'],
            ['category_name' => 'Technology', 'description' => 'Technology books', 'status' => 'active'],
        ]);
    }
}
