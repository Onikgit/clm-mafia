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
        Schema::create('tournament_points', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Название системы градации');
            $table->json('points')->comment('JSON с градацией очков по размеру сетки');
            $table->boolean('is_active')->default(1)->comment('Активна ли эта система');
            $table->timestamps();
        });

        // Вставить стандартную систему градации
        DB::table('tournament_points')->insert([
            'name' => 'Стандартная система MWT',
            'points' => json_encode([
                "10" => [
                    "1" => 9.5, "2" => 6.5, "3" => 4.5, "4" => 2, "5" => 1.5,
                    "6" => 1, "7" => 0.5, "8" => 0, "9" => 0, "10" => 0
                ],
                "20" => [
                    "1" => 14, "2" => 12.5, "3" => 9, "4" => 8.5, "5" => 7,
                    "6" => 6.5, "7" => 4, "8" => 3.5, "9" => 3, "10" => 2.5,
                    "11" => 2, "12" => 1.5, "13" => 1, "14" => 0.5, "15" => 0,
                    "16" => 0, "17" => 0, "18" => 0, "19" => 0, "20" => 0
                ],
                "30" => [
                    "1" => 18.5, "2" => 16.5, "3" => 14.5, "4" => 12, "5" => 11.5,
                    "6" => 11, "7" => 9.5, "8" => 9, "9" => 8.5, "10" => 6,
                    "11" => 5.5, "12" => 5, "13" => 4.5, "14" => 4, "15" => 3.5,
                    "16" => 3, "17" => 2.5, "18" => 2, "19" => 1.5, "20" => 1,
                    "21" => 0.5, "22" => 0, "23" => 0, "24" => 0, "25" => 0,
                    "26" => 0, "27" => 0, "28" => 0, "29" => 0, "30" => 0
                ],
                "40" => [
                    "1" => 23, "2" => 20.5, "3" => 18, "4" => 17.5, "5" => 14,
                    "6" => 14.5, "7" => 14, "8" => 13.5, "9" => 13, "10" => 11.5,
                    "11" => 11, "12" => 10.5, "13" => 8, "14" => 7.5, "15" => 7,
                    "16" => 6.5, "17" => 6, "18" => 5.5, "19" => 5, "20" => 4.5,
                    "21" => 4, "22" => 3.5, "23" => 3, "24" => 2.5, "25" => 2,
                    "26" => 1.5, "27" => 1, "28" => 0.5, "29" => 0, "30" => 0,
                    "31" => 0, "32" => 0, "33" => 0, "34" => 0, "35" => 0,
                    "36" => 0, "37" => 0, "38" => 0, "39" => 0, "40" => 0
                ]
            ]),
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tournament_points');
    }
};
