<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Bookmark;
use App\Models\Borrowing;
use App\Models\LibraryNotification;
use App\Models\MemberSetting;
use App\Models\Payment;
use App\Models\ReturnRequest;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function requestBorrowing(Request $r)
    {
        $d = $r->validate(['book_id' => 'required|exists:books,book_id']);

        return DB::transaction(function () use ($r, $d) {
            $u = $r->user();
            $book = Book::whereKey($d['book_id'])->lockForUpdate()->firstOrFail();
            if ($book->status !== 'active' || $book->available_copies < 1) {
                throw ValidationException::withMessages(['book_id' => ['This book is not currently available.']]);
            }$max = (int) setting('maximum_active_loans', 3);
            $active = $u->borrowings()->whereIn('status', ['pending', 'borrowed', 'overdue', 'return_requested'])->count();
            if ($active >= $max) {
                throw ValidationException::withMessages(['book_id' => ['You have reached the active borrowing limit.']]);
            }$period = (int) setting('borrowing_period_days', 14);
            $b = Borrowing::create(['user_id' => $u->id, 'book_id' => $book->book_id, 'request_date' => now(), 'fee_snapshot' => $book->borrowing_fee, 'status' => 'pending', 'borrow_period_days' => $period]);

            return response()->json($b->load('book'), 201);
        });
    }

    public function myBorrowing(Request $r, Borrowing $borrowing)
    {
        abort_unless($borrowing->user_id === $r->user()->id, 404);

        return $borrowing->load(['book', 'payment']);
    }

    public function paymentInfo()
    {
        return response()->json(['payment_provider' => setting('payment_provider', 'KBZPay'), 'payment_account_name' => setting('payment_account_name', 'Digital Library'), 'payment_account_number' => setting('payment_account_number', ''), 'currency' => setting('currency', 'MMK')]);
    }

    public function myBorrowings(Request $r)
    {
        return $r->user()->borrowings()->with(['book', 'payment'])->whereIn('status', ['pending', 'borrowed', 'overdue', 'return_requested'])->latest()->paginate(15);
    }

    public function history(Request $r)
    {
        return $r->user()->borrowings()->with(['book', 'payment', 'returnRequest'])->latest()->paginate(15);
    }

    public function submitPayment(Request $r, Borrowing $borrowing)
    {
        abort_unless($borrowing->user_id === $r->user()->id, 404);
        $d = $r->validate(['payment_method' => 'required|string|in:KBZPay,WavePay,Bank Transfer', 'transaction_reference' => 'required|string|max:120|regex:/^[A-Za-z0-9 _.-]+$/', 'account_holder_name' => 'required|string|max:150', 'receipt' => 'nullable|file|mimes:jpg,jpeg,png|max:5120']);
        $newPath = null;
        $oldPath = null;
        try {
            if ($r->hasFile('receipt')) {
                $newPath = $r->file('receipt')->store('payment-receipts');
            }$p = DB::transaction(function () use ($d, $borrowing, $newPath, &$oldPath) {
                $b = Borrowing::whereKey($borrowing->borrowing_id)->lockForUpdate()->firstOrFail();
                if ($b->status !== 'pending') {
                    throw ValidationException::withMessages(['borrowing' => ['Payment can only be submitted for a pending request.']]);
                }$existing = Payment::where('borrowing_id', $b->borrowing_id)->lockForUpdate()->first();
                if ($existing && $existing->status !== 'rejected') {
                    throw ValidationException::withMessages(['payment' => ['A payment has already been submitted for this borrowing.']]);
                }$dup = Payment::where('transaction_reference', $d['transaction_reference'])->where('status', '!=', 'rejected')->when($existing, fn ($q) => $q->where('payment_id', '!=', $existing->payment_id))->exists();
                if ($dup) {
                    throw ValidationException::withMessages(['transaction_reference' => ['This transaction reference has already been used.']]);
                }$path = $newPath ?? $existing?->receipt_path;
                $attrs = ['amount' => $b->fee_snapshot, 'payment_method' => $d['payment_method'], 'transaction_reference' => $d['transaction_reference'], 'account_holder_name' => $d['account_holder_name'], 'receipt_path' => $path, 'submitted_at' => now(), 'status' => 'pending', 'verified_by' => null, 'verified_at' => null, 'rejection_reason' => null];
                if ($existing) {
                    $oldPath = $existing->receipt_path;
                    $existing->update($attrs);

                    return $existing;
                }

return Payment::create(array_merge(['borrowing_id' => $b->borrowing_id], $attrs));
            });
            if ($newPath && $oldPath && $oldPath !== $newPath) {
                Storage::disk('local')->delete($oldPath);
            }

return response()->json($p->fresh()->load('borrowing.book'), 201);
        } catch (\Throwable $e) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }throw $e;
        }
    }

    public function payments(Request $r)
    {
        return Payment::whereHas('borrowing', fn ($q) => $q->where('user_id', $r->user()->id))->with('borrowing.book')->latest('submitted_at')->paginate(15);
    }

    public function downloadReceipt(Request $r, Payment $payment)
    {
        abort_unless($payment->borrowing->user_id === $r->user()->id, 404);
        if (! $payment->receipt_path) {
            throw ValidationException::withMessages(['receipt' => ['No receipt attached.']]);
        }$path = Storage::disk('local')->path($payment->receipt_path);
        if (! file_exists($path)) {
            throw ValidationException::withMessages(['receipt' => ['Receipt file not found.']]);
        }

return response()->file($path, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'inline; filename="'.basename($payment->receipt_path).'"']);
    }

    public function requestReturn(Request $r, Borrowing $borrowing)
    {
        abort_unless($borrowing->user_id === $r->user()->id, 404);
        if (! in_array($borrowing->status, ['borrowed', 'overdue'])) {
            throw ValidationException::withMessages(['borrowing' => ['This borrowing cannot be returned yet.']]);
        }$d = $r->validate(['condition_notes' => 'nullable|string|max:2000']);
        $existing = ReturnRequest::where('borrowing_id', $borrowing->borrowing_id)->first();
        if ($existing && $existing->status === 'rejected') {
            $existing->delete();
        } elseif ($existing && in_array($existing->status, ['pending', 'completed'])) {
            throw ValidationException::withMessages(['borrowing' => ['A return request already exists for this borrowing.']]);
        }$ret = ReturnRequest::create(['borrowing_id' => $borrowing->borrowing_id, 'request_date' => now(), 'condition_notes' => $d['condition_notes'] ?? null, 'status' => 'pending']);
        $borrowing->update(['status' => 'return_requested']);

        return response()->json($ret, 201);
    }

    public function cancelBorrowing(Request $r, Borrowing $borrowing)
    {
        abort_unless($borrowing->user_id === $r->user()->id, 404);
        if ($borrowing->status !== 'pending') {
            throw ValidationException::withMessages(['borrowing' => ['Only pending borrowings can be cancelled.']]);
        }$borrowing->delete();

        return response()->json(['message' => 'Borrowing cancelled']);
    }

    public function reviews(Request $r)
    {
        return Review::where('user_id', $r->user()->id)->with('book')->latest()->paginate(15);
    }

    public function storeReview(Request $r)
    {
        $d = $r->validate(['book_id' => 'required|exists:books,book_id', 'rating' => 'required|integer|min:1|max:5', 'comment' => 'required|string|max:2000']);
        $eligible = $r->user()->borrowings()->where('book_id', $d['book_id'])->whereIn('status', ['borrowed', 'overdue', 'returned'])->exists();
        if (! $eligible) {
            throw ValidationException::withMessages(['book_id' => ['You can review a book after borrowing it.']]);
        }$review = Review::updateOrCreate(['user_id' => $r->user()->id, 'book_id' => $d['book_id']], ['rating' => $d['rating'], 'comment' => $d['comment']]);

        return response()->json($review->load('book'), 201);
    }

    public function notifications(Request $r)
    {
        return $r->user()->libraryNotifications()->latest('created_at')->paginate(20);
    }

    public function readNotification(Request $r, LibraryNotification $notification)
    {
        abort_unless($notification->user_id === $r->user()->id, 404);
        $notification->update(['is_read' => true]);

        return $notification;
    }

    public function updateProfile(Request $r)
    {
        $d = $r->validate(['full_name' => 'sometimes|required|string|max:150', 'phone' => 'nullable|string|max:30', 'email' => 'sometimes|required|email|unique:users,email,'.$r->user()->id]);
        if (isset($d['full_name'])) {
            $d['name'] = $d['full_name'];
        }$r->user()->update($d);

        return $r->user()->fresh();
    }

    public function updatePassword(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|confirmed']);
        $r->user()->update(['password' => $d['password']]);

        return response()->json(['message' => 'Password updated']);
    }

    public function bookContent(Request $r, Book $book)
    {
        if (! $book->content_file) {
            throw ValidationException::withMessages(['book' => ['This book has no content available.']]);
        }$hasAccess = Borrowing::where('user_id', $r->user()->id)->where('book_id', $book->book_id)->whereIn('status', ['borrowed', 'overdue'])->exists();
        if (! $hasAccess) {
            throw ValidationException::withMessages(['book' => ['You must have an active borrowing to read this book.']]);
        }$path = Storage::disk('local')->path($book->content_file);
        if (! file_exists($path)) {
            throw ValidationException::withMessages(['book' => ['Book content file not found.']]);
        }$fileName = (preg_replace('/[^a-zA-Z0-9_.-]/', '_', $book->title ?? 'book')).'.pdf';
        $response = response()->file($path, ['Content-Type' => $book->content_type ?? 'application/pdf', 'X-Content-Type-Options' => 'nosniff'], 'inline', $fileName);
        $response->headers->set('Cache-Control', 'private, max-age=300');

        return $response;
    }

    public function signedContentUrl(Request $r, Book $book)
    {
        if (! $book->content_file) {
            throw ValidationException::withMessages(['book' => ['This book has no content available.']]);
        }$hasAccess = Borrowing::where('user_id', $r->user()->id)->where('book_id', $book->book_id)->whereIn('status', ['borrowed', 'overdue'])->exists();
        if (! $hasAccess) {
            throw ValidationException::withMessages(['book' => ['You must have an active borrowing to read this book.']]);
        }$path = Storage::disk('local')->path($book->content_file);
        if (! file_exists($path)) {
            throw ValidationException::withMessages(['book' => ['Book content file not found.']]);
        }$signedUrl = URL::temporarySignedRoute('pdf.signed', now()->addMinutes(5), ['book' => $book->book_id]);

        return response()->json(['url' => $signedUrl]);
    }

    public function serveSignedContent(Request $r, Book $book)
    {
        if (! $book->content_file) {
            abort(404, 'Book content not found.');
        }$path = Storage::disk('local')->path($book->content_file);
        if (! file_exists($path)) {
            abort(404, 'Book content file not found.');
        }$fileName = (preg_replace('/[^a-zA-Z0-9_.-]/', '_', $book->title ?? 'book')).'.pdf';
        $response = response()->file($path, ['Content-Type' => $book->content_type ?? 'application/pdf', 'X-Content-Type-Options' => 'nosniff'], 'inline', $fileName);
        $response->headers->set('Cache-Control', 'private, max-age=300');

        return $response;
    }

    public function settings(Request $r)
    {
        $settings = MemberSetting::where('user_id', $r->user()->id)->pluck('setting_value', 'setting_key');

        return response()->json($settings);
    }

    public function updateSettings(Request $r)
    {
        $d = $r->validate(['appearance' => 'sometimes|string|in:light,dark', 'language' => 'sometimes|string|max:20', 'email_notifications' => 'sometimes|boolean', 'borrowing_reminders' => 'sometimes|boolean', 'borrowing_updates' => 'sometimes|boolean', 'payment_updates' => 'sometimes|boolean']);
        foreach ($d as $key => $value) {
            MemberSetting::updateOrCreate(['user_id' => $r->user()->id, 'setting_key' => $key], ['setting_value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]);
        }

return response()->json(['message' => 'Settings saved']);
    }

    public function getBookmark(Request $r, Book $book)
    {
        $bm = Bookmark::where('user_id', $r->user()->id)->where('book_id', $book->book_id)->first();

        return response()->json($bm ?: ['page_number' => 0, 'chapter_index' => 0, 'progress_percentage' => 0]);
    }

    public function saveBookmark(Request $r, Book $book)
    {
        $d = $r->validate(['page_number' => 'nullable|integer|min:0', 'chapter_index' => 'nullable|integer|min:0', 'progress_percentage' => 'nullable|numeric|min:0|max:100', 'content_type' => 'nullable|string|max:20']);
        Bookmark::updateOrCreate(['user_id' => $r->user()->id, 'book_id' => $book->book_id],['page_number' => $d['page_number'] ?? 0, 'chapter_index' => $d['chapter_index'] ?? 0, 'progress_percentage' => $d['progress_percentage'] ?? 0, 'content_type' => $d['content_type'] ?? null]);

        return response()->json(['message' => 'Bookmark saved']);
    }
}
