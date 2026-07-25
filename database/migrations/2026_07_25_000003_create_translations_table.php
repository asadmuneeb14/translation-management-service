<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('key', 191);
            $table->foreignId('locale_id')->constrained('locales')->cascadeOnDelete();
            $table->text('content');
            $table->timestamps();

            $table->unique(['key', 'locale_id']);
            $table->index('key');
            $table->index(['locale_id', 'key']);
            $table->index(['locale_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
