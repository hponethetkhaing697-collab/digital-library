<?php

namespace App\Console\Commands;

use App\Models\Borrowing;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class MarkOverdueBorrowings extends Command
{
    protected $signature = 'library:mark-overdue';
    protected $description = 'Mark borrowings as overdue when due date has passed and book not returned';

    public function handle(): int
    {
        $today = Carbon::today()->toDateString();
        $count = Borrowing::where('status', 'borrowed')
            ->whereDate('due_date', '<', $today)
            ->whereNull('returned_at')
            ->update(['status' => 'overdue']);

        $this->info("Marked {$count} borrowing(s) as overdue.");

        return 0;
    }
}
