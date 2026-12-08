<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $t) {
            $t->string('content_file')->nullable()->after('cover_image');
            $t->string('content_type')->nullable()->after('content_file');
            $t->unsignedBigInteger('content_size')->nullable()->after('content_type');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $t) {
            $t->dropColumn(['content_file', 'content_type', 'content_size']);
        });
    }
};
