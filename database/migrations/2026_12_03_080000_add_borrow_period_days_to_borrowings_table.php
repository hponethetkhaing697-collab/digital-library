<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowings', function (Blueprint $t) {
            if (!Schema::hasColumn('borrowings', 'borrow_period_days')) {
                $t->unsignedSmallInteger('borrow_period_days')->nullable()->after('due_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowings', function (Blueprint $t) {
            if (Schema::hasColumn('borrowings', 'borrow_period_days')) {
                $t->dropColumn('borrow_period_days');
            }
        });
    }
};
