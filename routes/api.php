<?php
use App\Http\Controllers\Api\{AuthController, BookController, MemberController, AdminController};
use App\Models\{Author, Category};
use Illuminate\Support\Facades\Route;

Route::middleware('cors')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok', 'service' => 'Digital Library API']));
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{book}', [BookController::class, 'show']);
    Route::get('/authors', fn () => Author::where('status', 'active')->orderBy('author_name')->get());
    Route::get('/categories', fn () => Category::where('status', 'active')->orderBy('category_name')->get());

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/me/profile', [MemberController::class, 'updateProfile']);
        Route::patch('/me/password', [MemberController::class, 'updatePassword']);
        Route::post('/borrowings', [MemberController::class, 'requestBorrowing']);
        Route::get('/payment-info', [MemberController::class, 'paymentInfo']);
        Route::get('/my/borrowings', [MemberController::class, 'myBorrowings']);
        Route::get('/my/borrowings/history', [MemberController::class, 'history']);
        Route::get('/my/borrowings/{borrowing}', [MemberController::class, 'myBorrowing']);
        Route::post('/borrowings/{borrowing}/payment', [MemberController::class, 'submitPayment']);
        Route::get('/my/payments', [MemberController::class, 'payments']);
        Route::get('/my/payments/{payment}/receipt', [MemberController::class, 'downloadReceipt']);
        Route::post('/borrowings/{borrowing}/return-request', [MemberController::class, 'requestReturn']);
        Route::delete('/borrowings/{borrowing}/cancel', [MemberController::class, 'cancelBorrowing']);
        Route::get('/my/reviews', [MemberController::class, 'reviews']);
        Route::post('/reviews', [MemberController::class, 'storeReview']);
        Route::get('/my/notifications', [MemberController::class, 'notifications']);
        Route::patch('/notifications/{notification}/read', [MemberController::class, 'readNotification']);
        Route::get('/my/books/{book}/content', [MemberController::class, 'bookContent']);
        Route::get('/my/books/{book}/content/signed', [MemberController::class, 'signedContentUrl']);
        Route::get('/my/bookmarks/{book}', [MemberController::class, 'getBookmark']);
        Route::post('/my/bookmarks/{book}', [MemberController::class, 'saveBookmark']);
        Route::get('/me/settings', [MemberController::class, 'settings']);
        Route::put('/me/settings', [MemberController::class, 'updateSettings']);

        // Admin routes (role:admin)
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/authors', [AdminController::class, 'authors']);
            Route::post('/authors', [AdminController::class, 'saveAuthor']);
            Route::put('/authors/{author}', [AdminController::class, 'saveAuthor']);
            Route::delete('/authors/{author}', [AdminController::class, 'deleteAuthor']);

            Route::get('/categories', [AdminController::class, 'categories']);
            Route::post('/categories', [AdminController::class, 'saveCategory']);
            Route::put('/categories/{category}', [AdminController::class, 'saveCategory']);
            Route::delete('/categories/{category}', [AdminController::class, 'deleteCategory']);

            Route::get('/users', [AdminController::class, 'users']);
            Route::patch('/users/{user}', [AdminController::class, 'updateUser']);

            Route::get('/books', [BookController::class, 'index']);
            Route::post('/books', [BookController::class, 'store']);
            Route::put('/books/{book}', [BookController::class, 'update']);
            Route::delete('/books/{book}', [BookController::class, 'destroy']);
            Route::post('/books/{book}/content', [BookController::class, 'uploadContent']);

            Route::get('/borrowings', [AdminController::class, 'borrowings']);
            Route::post('/borrowings/{borrowing}/approve', [AdminController::class, 'approveBorrowing']);
            Route::post('/borrowings/{borrowing}/reject', [AdminController::class, 'rejectBorrowing']);

            Route::get('/returns', [AdminController::class, 'returns']);
            Route::post('/returns/{returnRequest}/process', [AdminController::class, 'processReturn']);

            Route::get('/payments', [AdminController::class, 'payments']);
            Route::post('/payments/{payment}/verify', [AdminController::class, 'verifyPayment']);
            Route::post('/payments/{payment}/reject', [AdminController::class, 'rejectPayment']);
            Route::get('/payments/{payment}/receipt', [AdminController::class, 'downloadReceipt']);

            Route::get('/settings', [AdminController::class, 'settings']);
            Route::put('/settings', [AdminController::class, 'updateSettings']);

            Route::get('/reports/summary', [AdminController::class, 'reportSummary']);
        });
    });

    Route::get('/pdf/{book}/signed', [MemberController::class, 'serveSignedContent'])->name('pdf.signed')->middleware('signed');
});
