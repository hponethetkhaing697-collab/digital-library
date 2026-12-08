<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(Request $r)
    {
        $q = Book::with(['authors', 'category']);
        $user = $r->user();
        if (! $user || $user->role !== 'admin') {
            $q->where('status', 'active');
        }if ($s = $r->query('search')) {
            $q->where(fn ($x) => $x->where('title', 'like', "%$s%")->orWhere('isbn', 'like', "%$s%"));
        }if ($r->boolean('available')) {
            $q->where('available_copies', '>', 0);
        }if ($c = $r->query('category_id')) {
            $q->where('category_id', $c);
        }if ($r->query('status')) {
            $q->where('status', $r->query('status'));
        }

return response($q->orderBy('title')->paginate(20))->header('Access-Control-Allow-Origin', '*')->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, Accept, X-Requested-With');
    }

    public function show(Book $book)
    {
        return $book->load(['authors', 'category', 'reviews.user']);
    }

    public function store(Request $r)
    {
        return DB::transaction(function () use ($r) {
            $d = $r->validate(['category_id' => 'nullable|exists:categories,category_id', 'title' => 'required|string|max:255', 'isbn' => 'nullable|string|max:30|unique:books,isbn', 'publisher' => 'nullable|string|max:255', 'published_year' => 'nullable|integer|min:1000|max:2100', 'borrowing_fee' => 'nullable|numeric|min:0', 'total_copies' => 'required|integer|min:0', 'status' => 'nullable|in:active,inactive', 'author_ids' => 'nullable|array', 'author_ids.*' => 'exists:authors,author_id', 'content_file' => 'nullable|file|mimes:pdf|max:51200'], ['isbn.unique' => 'This ISBN is already in use by another book.']);
$ids = $d['author_ids'] ?? [];
unset($d['author_ids']);
if (isset($d['isbn']) && trim($d['isbn']) === '') {
    $d['isbn'] = null;
}
            $d['borrowing_fee'] = $d['borrowing_fee'] ?? (float) setting('default_borrowing_fee', 2000);
            $d['available_copies'] = $d['total_copies'];
            $d['status'] = $d['status'] ?? 'active';
            $pdfPath = null;
            if ($r->hasFile('content_file')) {
                $file = $r->file('content_file');
                $mime = $file->getClientMimeType();
                if ($mime !== 'application/pdf') {
                    throw ValidationException::withMessages(['content_file' => ['File must be a valid PDF.']]);
                }$pdfPath = $file->store('book-pdfs', 'local');
                $d['content_file'] = $pdfPath;
                $d['content_type'] = $mime;
                $d['content_size'] = $file->getSize();
            }if ($r->hasFile('cover_image')) {
                $d['cover_image'] = $r->file('cover_image')->store('book-covers', 'public');
            }$b = Book::create($d);
            $b->authors()->sync($ids);

            return response()->json($b->load(['authors', 'category']), 201);
        });
    }

    public function update(Request $r, Book $book)
    {
        return DB::transaction(function () use ($r, $book) {
            $oldPdf = $book->content_file;
            $d = $r->validate(['category_id' => 'nullable|exists:categories,category_id', 'title' => 'sometimes|required|string|max:255', 'isbn' => 'nullable|string|max:30|unique:books,isbn,'.$book->book_id.',book_id', 'publisher' => 'nullable|string|max:255', 'published_year' => 'nullable|integer|min:1000|max:2100', 'borrowing_fee' => 'nullable|numeric|min:0', 'total_copies' => 'sometimes|integer|min:0', 'status' => 'nullable|in:active,inactive', 'author_ids' => 'nullable|array', 'author_ids.*' => 'exists:authors,author_id', 'content_file' => 'nullable|file|mimes:pdf|max:51200', 'remove_content_file' => 'nullable|boolean'], ['isbn.unique' => 'This ISBN is already in use by another book.']);
$ids = $d['author_ids'] ?? null;
unset($d['author_ids']);
if (isset($d['isbn']) && trim($d['isbn']) === '') {
    $d['isbn'] = null;
}
            if (isset($d['total_copies'])) {
                $used = $book->total_copies - $book->available_copies;
                $d['available_copies'] = max(0, $d['total_copies'] - $used);
            }if ($r->hasFile('content_file')) {
                $file = $r->file('content_file');
                $mime = $file->getClientMimeType();
                if ($mime !== 'application/pdf') {
                    throw ValidationException::withMessages(['content_file' => ['File must be a valid PDF.']]);
                }if ($oldPdf && Storage::disk('local')->exists($oldPdf)) {
                    Storage::disk('local')->delete($oldPdf);
                }$newPdf = $file->store('book-pdfs', 'local');
                $d['content_file'] = $newPdf;
                $d['content_type'] = $mime;
                $d['content_size'] = $file->getSize();
            } elseif ($r->boolean('remove_content_file') && $oldPdf) {
                if (Storage::disk('local')->exists($oldPdf)) {
                    Storage::disk('local')->delete($oldPdf);
                }$d['content_file'] = null;
                $d['content_type'] = null;
                $d['content_size'] = null;
            }if ($r->hasFile('cover_image')) {
                $d['cover_image'] = $r->file('cover_image')->store('book-covers', 'public');
            }$book->update($d);
            if ($ids !== null) {
                $book->authors()->sync($ids);
            }

return $book->fresh()->load(['authors', 'category']);
        });
    }

    public function destroy(Book $book)
    {
        if ($book->content_file && Storage::disk('local')->exists($book->content_file)) {
            Storage::disk('local')->delete($book->content_file);
        }
        if ($book->cover_image && Storage::disk('public')->exists($book->cover_image)) {
            Storage::disk('public')->delete($book->cover_image);
        }
        $book->authors()->detach();
        $book->delete();

        return response()->json(['message' => 'Book deleted']);
    }

    public function uploadContent(Request $r, Book $book)
    {
        $d = $r->validate(['content_file' => 'required|file|mimes:pdf|max:51200']);
        $file = $r->file('content_file');
        $mime = $file->getClientMimeType();
        if ($mime !== 'application/pdf') {
            throw ValidationException::withMessages(['content_file' => ['File must be a valid PDF.']]);
        }if ($book->content_file && Storage::disk('local')->exists($book->content_file)) {
            Storage::disk('local')->delete($book->content_file);
        }$path = $file->store('book-pdfs', 'local');
        $book->update(['content_file' => $path, 'content_type' => $mime, 'content_size' => $file->getSize()]);

        return response()->json($book->fresh());
    }
}
