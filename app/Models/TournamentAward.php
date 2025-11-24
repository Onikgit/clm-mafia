<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TournamentAward extends Model
{
    use HasFactory;

    // Типы наград
    const AWARD_TYPES = [
        'winner' => 'Победитель турнира',
        'best_red' => 'Лучший красный',
        'best_black' => 'Лучший черный',
        'mvp' => 'MVP турнира',
        'most_killed_first' => 'Чаще всех убит первым',
    ];

    protected $fillable = [
        'tournament_id',
        'user_id',
        'award_type',
        'position'
    ];

    public function tournament()
    {
        return $this->belongsTo(Tournament::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Получить название награды
     */
    public function getAwardTypeName(): string
    {
        return self::AWARD_TYPES[$this->award_type] ?? 'Неизвестная награда';
    }
}
