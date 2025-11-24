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
        // Добавляем уровень игрока в таблицу users
        Schema::table('users', function (Blueprint $table) {
            $table->enum('player_level', ['beginner', 'amateur', 'pro'])
                ->default('beginner')
                ->after('email_verified_at')
                ->comment('Уровень игрока: beginner=1, amateur=2, pro=3');
        });

        // Добавляем требуемый уровень и тип турнира в таблицу tournaments
        Schema::table('tournaments', function (Blueprint $table) {
            $table->enum('required_level', ['beginner', 'amateur', 'pro'])
                ->default('beginner')
                ->after('phase')
                ->comment('Минимально требуемый уровень игрока для участия');

            $table->enum('type', ['club_tournament_game', 'club_fan_game', 'minicap', 'tournament', 'pro_tournament'])
                ->default('tournament')
                ->after('required_level')
                ->comment('Тип турнира');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('player_level');
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropColumn(['required_level', 'type']);
        });
    }
};
