<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TournamentParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'tournament_id',
        'user_id',
        'total_score',
        'games_count',
        'red_games',
        'black_games',
        'mvp_count',
        'first_killed_count',
        'final_place',
        'final_score'
    ];

    protected $casts = [
        'total_score' => 'decimal:2',
        'final_score' => 'decimal:2',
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
     * Обновить статистику участника на основе завершенных игр
     * Вызывается автоматически после каждой завершенной игры
     */
    public function updateStatistics(): void
    {
        // Собираем статистику по всем завершенным играм этого турнира для этого игрока
        $stats = DB::table('game_participants')
            ->join('games', 'games.id', '=', 'game_participants.game_id')
            ->join('events', 'events.id', '=', 'games.event_id')
            ->where('events.tournament_id', $this->tournament_id)
            ->where('game_participants.user_id', $this->user_id)
            ->where('games.is_finished', 1)
            ->where('game_participants.score_count_flag', '1')
            ->selectRaw('
                COALESCE(SUM(game_participants.score_total), 0) as total_score,
                COUNT(DISTINCT game_participants.game_id) as games_count,
                SUM(CASE WHEN game_participants.role IN ("citizen", "sheriff") THEN 1 ELSE 0 END) as red_games,
                SUM(CASE WHEN game_participants.role IN ("mafia", "don") THEN 1 ELSE 0 END) as black_games,
                COALESCE(SUM(game_participants.score_1 + game_participants.score_2 + game_participants.score_3 + game_participants.score_4), 0) as mvp_count,
                SUM(CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(games.props, \'$."first-kill"\')) = game_participants.slot THEN 1 ELSE 0 END) as first_killed_count
            ')
            ->first();

        // Обновляем текущую статистику
        $this->update([
            'total_score' => $stats->total_score ?? 0,
            'games_count' => $stats->games_count ?? 0,
            'red_games' => $stats->red_games ?? 0,
            'black_games' => $stats->black_games ?? 0,
            'mvp_count' => $stats->mvp_count ?? 0,
            'first_killed_count' => $stats->first_killed_count ?? 0,
        ]);
    }
}
