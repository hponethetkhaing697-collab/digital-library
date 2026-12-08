<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Author;

class AuthorSeeder extends Seeder
{
    public function run(): void
    {
        Author::insert([
            ['author_name' => 'George Orwell', 'biography' => 'English novelist and essayist.', 'status' => 'active'],
            ['author_name' => 'J.K. Rowling', 'biography' => 'British author, best known for Harry Potter.', 'status' => 'active'],
            ['author_name' => 'Stephen King', 'biography' => 'American author of horror, supernatural fiction.', 'status' => 'active'],
            ['author_name' => 'Agatha Christie', 'biography' => 'English writer known for detective novels.', 'status' => 'active'],
            ['author_name' => 'Haruki Murakami', 'biography' => 'Japanese writer.', 'status' => 'active'],
        ]);
    }
}
