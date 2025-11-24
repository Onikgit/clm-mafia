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
        // Добавляем флаг завершения игры в таблицу games
        Schema::table('games', function (Blueprint $table) {
            $table->boolean('is_finished')->default(0)->after('protocol')
                ->comment('Игра завершена и результаты учтены в статистике');
        });

        // Добавляем флаг учета результатов участника в таблицу game_participants
        Schema::table('game_participants', function (Blueprint $table) {
            $table->enum('score_count_flag', ['0', '1'])->default('0')->after('warns')
                ->comment('Флаг учета результатов игры в турнирной статистике');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('is_finished');
        });

        Schema::table('game_participants', function (Blueprint $table) {
            $table->dropColumn('score_count_flag');
        });
    }
};
