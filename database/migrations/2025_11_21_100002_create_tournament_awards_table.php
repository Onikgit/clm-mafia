<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tournament_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            $table->string('award_type', 50)->comment('Тип награды: winner, best_red, best_black, mvp, most_killed_first');
            $table->integer('position')->nullable()->comment('Позиция внутри награды (для топ-3)');

            $table->timestamps();

            // Индексы для быстрого поиска
            $table->index(['tournament_id', 'award_type']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tournament_awards');
    }
};
