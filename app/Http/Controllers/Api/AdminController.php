<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\LibraryNotification;
use App\Models\LibrarySetting;
use App\Models\Payment;
use App\Models\ReturnRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function authors(Request $r)
    {
        $q = Author::withCount('books');
        if ($s = $r->query('search')) {
            $q->where('author_name', 'like', "%$s%");
        }
        if ($s = $r->query('status')) {
            $q->where('status', $s);
        }
        return $q->orderBy('author_name')->paginate(20);
    }

    public function saveAuthor(Request $r, ?Author $author = null)
    {
        $d = $r->validate(['author_name' => 'required|string|max:180', 'biography' => 'nullable|string', 'status' => 'required|in:active,inactive']);
        $author = $author ?? new Author;
        $author->fill($d)->save();

        return response()->json($author, $author->wasRecentlyCreated ? 201 : 200);
    }

public function deleteAuthor(Author $author)
    {
        $author->books()->detach();
        $author->delete();
        return response()->json(['message' => 'Author deleted']);
    }

    public function categories(Request $r)
    {
        $q = Category::withCount('books');
        if ($s = $r->query('search')) {
            $q->where('category_name', 'like', "%$s%");
        }
        if ($s = $r->query('status')) {
            $q->where('status', $s);
        }
        return $q->orderBy('category_name')->paginate(20);
    }

    public function saveCategory(Request $r, ?Category $category = null)
    {
        $d = $r->validate(['category_name' => 'required|string|max:120', 'description' => 'nullable|string', 'status' => 'required|in:active,inactive']);
        $category = $category ?? new Category;
        $category->fill($d)->save();

        return response()->json($category, $category->wasRecentlyCreated ? 201 : 200);
    }

public function deleteCategory(Category $category)
    {
        $newStatus = $category->status === 'active' ? 'inactive' : 'active';
        $category->update(['status' => $newStatus]);
        return response()->json(['message' => 'Category ' . ($newStatus === 'active' ? 'activated' : 'deactivated')]);
    }

    public function users(Request $r)
    {
        $q = User::query()->where('role', 'member');
        if ($s = $r->query('search')) {
            $q->where(fn ($x) => $x->where('full_name', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
        }

return $q->withCount('borrowings')->latest()->paginate(20);
    }

    public function updateUser(Request $r, User $user)
    {
        $d = $r->validate(['status' => 'required|in:active,suspended', 'role' => 'sometimes|in:member,admin']);

        if ($user->id === $r->user()->id && ($d['status'] ?? '') === 'suspended') {
            throw ValidationException::withMessages(['status' => ['You cannot suspend your own account.']]);
        }

        if ($user->role === 'admin' && ($d['status'] ?? '') === 'suspended') {
            $activeAdmins = User::where('role', 'admin')->where('status', 'active')->where('id', '!=', $user->id)->count();
            if ($activeAdmins === 0) {
                throw ValidationException::withMessages(['status' => ['Cannot suspend the last active administrator.']]);
            }
        }

        if (($d['role'] ?? null) === 'admin' && $user->role !== 'admin') {
            $adminCount = User::where('role', 'admin')->count();
            if ($adminCount > 0) {
                throw ValidationException::withMessages(['role' => ['Only one administrator is allowed.']]);
            }
        }

        $user->update($d);

        return $user;
    }

    public function borrowings(Request $r)
    {
        $q = Borrowing::with(['user', 'book', 'payment']);
        if ($s = $r->query('status')) {
            $q->where('status', $s);
        }if ($s = $r->query('search')) {
            $q->where(fn ($x) => $x->whereHas('user', fn ($u) => $u->where('full_name', 'like', "%$s%")->orWhere('name', 'like', "%$s%"))->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%$s%")->orWhereHas('authors', fn ($a) => $a->where('author_name', 'like', "%$s%"))));
        }

return $q->latest()->paginate(20);
    }

    public function rejectBorrowing(Request $r, Borrowing $borrowing)
    {
        $d = $r->validate(['reason' => 'nullable|string|max:500']);
        if ($borrowing->status !== 'pending') {
            throw ValidationException::withMessages(['borrowing' => ['Only pending requests can be rejected.']]);
        }$borrowing->update(['status' => 'rejected']);
        LibraryNotification::create(['user_id' => $borrowing->user_id, 'title' => 'Borrowing request rejected', 'message' => $d['reason'] ?? 'Your borrowing request was rejected.', 'is_read' => false, 'created_at' => now()]);

        return $borrowing;
    }

    public function approveBorrowing(Request $r, Borrowing $borrowing)
    {
        return DB::transaction(function () use ($r, $borrowing) {
            $b = Borrowing::whereKey($borrowing->borrowing_id)->lockForUpdate()->firstOrFail();
            if ($b->status !== 'pending') {
                throw ValidationException::withMessages(['borrowing' => ['Only pending requests can be approved.']]);
            }if ($b->payment()->exists()) {
                throw ValidationException::withMessages(['borrowing' => ['This request has a payment submission. Verify the payment to activate it.']]);
            }$d = $r->validate(['borrow_period_days' => 'nullable|integer|min:1|max:365']);
            $period = (int) ($d['borrow_period_days'] ?? $b->borrow_period_days ?? setting('borrowing_period_days', 30));
            $b->update(['status' => 'borrowed', 'approved_at' => now(), 'due_date' => now()->addDays($period)->toDateString(), 'borrow_period_days' => $period]);
            $b->book()->decrement('available_copies');
            LibraryNotification::create(['user_id' => $b->user_id, 'title' => 'Borrowing request approved', 'message' => 'Your borrowing request has been approved. Your book is now active.', 'is_read' => false, 'created_at' => now()]);

            return $b;
        });
    }

public function payments(Request $r)
    {
        $q = Payment::with(['borrowing.book', 'borrowing.user', 'verifier']);
        if ($s = $r->query('status')) {
            $q->where('status', $s);
        }
        if ($s = $r->query('search')) {
            $q->where(fn ($x) => $x->whereHas('borrowing.user', fn ($u) => $u->where('full_name', 'like', "%$s%")->orWhere('name', 'like', "%$s%"))->orWhereHas('borrowing.book', fn ($b) => $b->where('title', 'like', "%$s%"))->orWhere('transaction_reference', 'like', "%$s%"));
        }

        return $q->latest('submitted_at')->paginate(20);
    }

    public function verifyPayment(Request $r, Payment $payment)
    {
        return DB::transaction(function () use ($r, $payment) {
            $p = Payment::whereKey($payment->payment_id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => ['This payment has already been reviewed.']]);
            }$b = Borrowing::whereKey($p->borrowing_id)->lockForUpdate()->firstOrFail();
            if ($b->status !== 'pending') {
                throw ValidationException::withMessages(['borrowing' => ['This borrowing is not eligible for activation.']]);
            }$book = Book::whereKey($b->book_id)->lockForUpdate()->firstOrFail();
            if ($book->available_copies < 1) {
                throw ValidationException::withMessages(['book' => ['No copies are currently available.']]);
            }$period = (int) ($b->borrow_period_days ?? setting('borrowing_period_days', 30));
            $p->update(['status' => 'verified', 'verified_by' => $r->user()->id, 'verified_at' => now()]);
            $b->update(['status' => 'borrowed', 'approved_at' => now(), 'due_date' => now()->addDays($period)->toDateString(), 'borrow_period_days' => $period]);
            $book->decrement('available_copies');
            LibraryNotification::create(['user_id' => $b->user_id, 'title' => 'Payment verified', 'message' => 'Your payment was verified and your borrowing is active.', 'is_read' => false, 'created_at' => now()]);

            return $p->fresh()->load('borrowing.book');
        });
    }

    public function rejectPayment(Request $r, Payment $payment)
    {
        return DB::transaction(function () use ($r, $payment) {
            $d = $r->validate(['reason' => 'required|string|max:500']);
            $p = Payment::whereKey($payment->payment_id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => ['This payment has already been reviewed.']]);
            }$p->update(['status' => 'rejected', 'rejection_reason' => $d['reason'], 'verified_by' => $r->user()->id, 'verified_at' => now()]);
            LibraryNotification::create(['user_id' => $p->borrowing->user_id, 'title' => 'Payment needs attention', 'message' => $d['reason'], 'is_read' => false, 'created_at' => now()]);

            return $p->fresh();
        });
    }

    public function downloadReceipt(Request $r, Payment $payment)
    {
        if (! $payment->receipt_path) {
            throw ValidationException::withMessages(['receipt' => ['No receipt attached.']]);
        }$path = Storage::disk('local')->path($payment->receipt_path);
        if (! file_exists($path)) {
            throw ValidationException::withMessages(['receipt' => ['Receipt file not found.']]);
        }

return response()->file($path, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'inline; filename="'.basename($payment->receipt_path).'"']);
    }

    public function returns(Request $r)
    {
        $q = ReturnRequest::with('borrowing.book', 'borrowing.user');
        if ($s = $r->query('status')) {
            $q->where('status', $s);
        }
        if ($s = $r->query('search')) {
            $q->where(fn ($x) => $x->whereHas('borrowing.user', fn ($u) => $u->where('full_name', 'like', "%$s%")->orWhere('name', 'like', "%$s%"))->orWhereHas('borrowing.book', fn ($b) => $b->where('title', 'like', "%$s%")));
        }
        return $q->latest()->paginate(20);
    }

    public function processReturn(Request $r, ReturnRequest $returnRequest)
    {
        $d = $r->validate(['status' => 'required|in:completed,rejected', 'condition_notes' => 'nullable|string|max:2000']);

        return DB::transaction(function () use ($r, $returnRequest, $d) {
            $ret = ReturnRequest::whereKey($returnRequest->return_id)->lockForUpdate()->firstOrFail();
            if ($ret->status !== 'pending') {
                throw ValidationException::withMessages(['return' => ['This return request was already processed.']]);
            }$b = Borrowing::whereKey($ret->borrowing_id)->lockForUpdate()->firstOrFail();
            $late = 0;
            if ($d['status'] === 'completed' && $b->due_date) {
                $grace = (int) setting('grace_period_days', 0);
                $lateDays = max(0, now()->startOfDay()->diffInDays($b->due_date->copy()->addDays($grace)->startOfDay(), false) * -1);
                $late = $lateDays * (float) setting('late_fee_per_day', 500);
            } $ret->update(['status' => $d['status'], 'condition_notes' => $d['condition_notes'] ?? $ret->condition_notes, 'late_fee' => $late, 'processed_by' => $r->user()->id, 'processed_at' => now()]);
            if ($d['status'] === 'completed') {
                $b->update(['status' => 'returned', 'returned_at' => now()]);
                $b->book()->increment('available_copies');
            } else {
                $b->update(['status' => 'borrowed']);
            }LibraryNotification::create(['user_id' => $b->user_id, 'title' => 'Return request updated', 'message' => $d['status'] === 'completed' ? 'Your book return was completed. Late fee: '.number_format($late, 2).' MMK' : 'Your return request needs attention.', 'is_read' => false, 'created_at' => now()]);

            return $ret->fresh()->load('borrowing.book', 'borrowing.user');
        });
    }

    public function settings()
    {
        return LibrarySetting::orderBy('setting_key')->get()->pluck('setting_value', 'setting_key');
    }

    public function updateSettings(Request $r)
    {
        $d = $r->validate(['default_borrowing_fee' => 'required|numeric|min:0', 'currency' => 'required|string|max:8', 'borrowing_period_days' => 'required|integer|min:1|max:365', 'maximum_active_loans' => 'required|integer|min:1|max:50', 'late_fee_per_day' => 'required|numeric|min:0', 'grace_period_days' => 'required|integer|min:0|max:365', 'payment_provider' => 'nullable|string|max:80', 'payment_account_name' => 'nullable|string|max:120', 'payment_account_number' => 'nullable|string|max:120', 'require_receipt_upload' => 'required|boolean', 'auto_activate_borrowing' => 'required|boolean']);
        foreach ($d as $k => $v) {
            LibrarySetting::updateOrCreate(['setting_key' => $k], ['setting_value' => is_bool($v) ? ($v ? '1' : '0') : (string) $v, 'updated_by' => $r->user()->id, 'updated_at' => now()]);
        }

return $this->settings();
    }

    public function reportSummary(Request $r)
    {
        $start = $r->query('start_date');
        $end = $r->query('end_date');
        $qBorrowing = Borrowing::query();
        $qPayment = Payment::query();
        $qReturn = ReturnRequest::query();
        if ($start) {
            $qBorrowing->whereDate('request_date', '>=', $start);
            $qPayment->whereDate('submitted_at', '>=', $start);
            $qReturn->whereDate('request_date', '>=', $start);
        }if ($end) {
            $qBorrowing->whereDate('request_date', '<=', $end);
            $qPayment->whereDate('submitted_at', '<=', $end);
            $qReturn->whereDate('request_date', '<=', $end);
        }

return response()->json(['total_books' => Book::count(), 'total_copies' => Book::sum('total_copies'), 'members' => User::where('role', 'member')->count(), 'active_borrowings' => Borrowing::whereIn('status', ['borrowed', 'overdue'])->count(), 'pending_payments' => Payment::where('status', 'pending')->count(), 'pending_borrowings' => Borrowing::where('status', 'pending')->count(), 'overdue_returns' => Borrowing::where('status', 'borrowed')->whereDate('due_date', '<', today())->count(), 'verified_payment_total' => Payment::where('status', 'verified')->sum('amount'), 'late_fee_total' => ReturnRequest::where('status','completed')->sum('late_fee'), 'period_borrowings' => $qBorrowing->count(), 'period_payments' => $qPayment->where('status','verified')->sum('amount'), 'period_returns' => $qReturn->where('status','completed')->count(), 'start_date' => $start, 'end_date' => $end]);
    }
}
