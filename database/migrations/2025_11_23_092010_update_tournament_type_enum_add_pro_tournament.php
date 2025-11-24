<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Изменяем тип столбца type, добавляя pro_tournament
        DB::statement("ALTER TABLE tournaments MODIFY COLUMN type ENUM('club_tournament_game', 'club_fan_game', 'minicap', 'tournament', 'pro_tournament') DEFAULT 'tournament' COMMENT 'Тип турнира'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Откатываем изменения, убираем pro_tournament
        DB::statement("ALTER TABLE tournaments MODIFY COLUMN type ENUM('club_tournament_game', 'club_fan_game', 'minicap', 'tournament') DEFAULT 'tournament' COMMENT 'Тип турнира'");
    }
};
