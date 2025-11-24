<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TournamentPoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'points',
        'is_active'
    ];

    protected $casts = [
        'points' => 'array',
        'is_active' => 'boolean'
    ];

    /**
     * Получить активную систему градации
     */
    public static function getActiveSystem()
    {
        return self::where('is_active', 1)->first();
    }

    /**
     * Определить размер сетки по количеству участников
     */
    public static function determineGridSize(int $participantsCount): string
    {
        // Правила округления: 23→20, 60→40
        $grids = [10, 20, 30, 40];

        foreach ($grids as $grid) {
            if ($participantsCount <= $grid) {
                return (string) $grid;
            }
        }

        return '40'; // Максимальная сетка
    }

    /**
     * Получить очки за место в турнире
     */
    public function getPointsForPlace(int $place, string $gridSize): float
    {
        $points = $this->points[$gridSize] ?? [];
        return $points[(string) $place] ?? 0;
    }
}
