<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_settings', function (Blueprint $t) {
            $t->increments('member_setting_id');
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('setting_key', 100);
            $t->text('setting_value')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'setting_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_settings');
    }
};
