<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Book;
use App\Models\Author;
use App\Models\Category;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $fiction = Category::where('category_name', 'Fiction')->first()->category_id;
        $scifi = Category::where('category_name', 'Science')->first()->category_id;
        $history = Category::where('category_name', 'History')->first()->category_id;

        $orwell = Author::where('author_name', 'George Orwell')->first()->author_id;
        $rowling = Author::where('author_name', 'J.K. Rowling')->first()->author_id;
        $king = Author::where('author_name', 'Stephen King')->first()->author_id;
        $christie = Author::where('author_name', 'Agatha Christie')->first()->author_id;
        $murakami = Author::where('author_name', 'Haruki Murakami')->first()->author_id;

        $books = [
            ['category_id' => $fiction, 'title' => '1984', 'isbn' => '978-0451524935', 'publisher' => 'Signet Classic', 'published_year' => 1949, 'borrowing_fee' => 2000, 'total_copies' => 5, 'available_copies' => 5, 'status' => 'active', 'description' => 'Dystopian social science fiction novel.', 'authors' => [$orwell]],
            ['category_id' => $fiction, 'title' => 'Harry Potter and the Philosopher\'s Stone', 'isbn' => '978-0747532743', 'publisher' => 'Bloomsbury', 'published_year' => 1997, 'borrowing_fee' => 2500, 'total_copies' => 3, 'available_copies' => 3, 'status' => 'active', 'description' => 'Fantasy novel by J.K. Rowling.', 'authors' => [$rowling]],
            ['category_id' => $scifi, 'title' => 'The Hitchhiker\'s Guide to the Galaxy', 'isbn' => '978-0345391803', 'publisher' => 'Pan Books', 'published_year' => 1979, 'borrowing_fee' => 2000, 'total_copies' => 4, 'available_copies' => 4, 'status' => 'active', 'description' => 'Comedy science fiction series.', 'authors' => [$orwell]],
            ['category_id' => $history, 'title' => 'Sapiens: A Brief History of Humankind', 'isbn' => '978-0062316097', 'publisher' => 'Harvill Secker', 'published_year' => 2011, 'borrowing_fee' => 3000, 'total_copies' => 2, 'available_copies' => 2, 'status' => 'active', 'description' => 'Book by Yuval Noah Harari.', 'authors' => [$murakami]],
        ];

        foreach ($books as $book) {
            $authorIds = $book['authors'];
            unset($book['authors']);
            $b = Book::create($book);
            $b->authors()->attach($authorIds);
        }
    }
}
