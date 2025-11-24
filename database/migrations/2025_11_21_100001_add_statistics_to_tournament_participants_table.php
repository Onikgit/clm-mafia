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
        Schema::table('tournament_participants', function (Blueprint $table) {
            // Агрегированная статистика за турнир
            $table->decimal('total_score', 10, 2)->default(0)->after('user_id')
                ->comment('Суммарный балл за все игры турнира');

            $table->integer('games_count')->default(0)->after('total_score')
                ->comment('Количество сыгранных игр');

            $table->integer('red_games')->default(0)->after('games_count')
                ->comment('Количество игр за красную команду');

            $table->integer('black_games')->default(0)->after('red_games')
                ->comment('Количество игр за чёрную/мафию');

            $table->integer('mvp_count')->default(0)->after('black_games')
                ->comment('Количество MVP в турнире');

            $table->integer('first_killed_count')->default(0)->after('mvp_count')
                ->comment('Количество игр, где убит первым');

            // Финальные результаты (заполняются при завершении турнира)
            $table->integer('final_place')->nullable()->after('first_killed_count')
                ->comment('Финальное место в турнире');

            $table->decimal('final_score', 10, 2)->nullable()->after('final_place')
                ->comment('Итоговые турнирные очки по таблице градации');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tournament_participants', function (Blueprint $table) {
            $table->dropColumn([
                'total_score',
                'games_count',
                'red_games',
                'black_games',
                'mvp_count',
                'first_killed_count',
                'final_place',
                'final_score'
            ]);
        });
    }
};
