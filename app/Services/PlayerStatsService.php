<?php

namespace App\Services;

use App\Models\User;
use App\Models\TournamentParticipant;
use App\Models\TournamentAward;
use Illuminate\Support\Facades\DB;

class PlayerStatsService
{
    /**
     * Получить карьерную статистику игрока
     */
    public function getCareerStats(User $user, ?int $year = null): array
    {
        $query = TournamentParticipant::where('user_id', $user->id)
            ->whereNotNull('final_place');

        // Фильтр по году если указан
        if ($year) {
            $query->whereHas('tournament', function ($q) use ($year) {
                $q->whereYear('date_start', $year);
            });
        }

        $participants = $query->with('tournament')->get();

        // Подсчет побед (1 место)
        $wins = $participants->where('final_place', 1)->count();

        // Топ-3 места
        $top3 = $participants->whereIn('final_place', [1, 2, 3])->count();

        // Общее количество турниров
        $totalTournaments = $participants->count();

        // Средний балл
        $avgScore = $participants->avg('total_score');

        // Общее количество игр
        $totalGames = $participants->sum('games_count');

        // Подсчет наград
        $awardsQuery = TournamentAward::where('user_id', $user->id);

        if ($year) {
            $awardsQuery->whereHas('tournament', function ($q) use ($year) {
                $q->whereYear('date_start', $year);
            });
        }

        $awards = $awardsQuery->get()->groupBy('award_type');

        return [
            'total_tournaments' => $totalTournaments,
            'wins' => $wins,
            'top3' => $top3,
            'total_games' => $totalGames,
            'avg_score' => round($avgScore, 2),
            'awards' => [
                'mvp' => $awards->get('mvp', collect())->count(),
                'best_red' => $awards->get('best_red', collect())->count(),
                'best_black' => $awards->get('best_black', collect())->count(),
                'most_killed_first' => $awards->get('most_killed_first', collect())->count(),
            ],
            'total_first_killed' => $participants->sum('first_killed_count'),
            'total_red_games' => $participants->sum('red_games'),
            'total_black_games' => $participants->sum('black_games'),
        ];
    }

    /**
     * Получить рейтинг игроков (клубный или общий)
     */
    public function getRating(?int $clubId = null, ?int $year = null, ?string $tournamentType = null): array
    {
        $query = TournamentParticipant::select([
            'user_id',
            DB::raw('SUM(final_score) as total_rating_points'),
            DB::raw('COUNT(*) as tournaments_played'),
            DB::raw('SUM(CASE WHEN final_place = 1 THEN 1 ELSE 0 END) as wins'),
        ])
            ->whereNotNull('final_score')
            ->with('user')
            ->groupBy('user_id');

        // Фильтр по клубу
        if ($clubId) {
            $query->whereHas('tournament', function ($q) use ($clubId) {
                $q->where('club_id', $clubId);
            });
        }

        // Фильтр по году
        if ($year) {
            $query->whereHas('tournament', function ($q) use ($year) {
                $q->whereYear('date_start', $year);
            });
        }

        // Фильтр по типу турнира
        if ($tournamentType) {
            $query->whereHas('tournament', function ($q) use ($tournamentType) {
                $q->where('type', $tournamentType);
            });
        }

        return $query->orderByDesc('total_rating_points')
            ->get()
            ->map(function ($item, $index) {
                return [
                    'place' => $index + 1,
                    'user_id' => $item->user_id,
                    'user_name' => $item->user->name,
                    'rating_points' => $item->total_rating_points,
                    'tournaments_played' => $item->tournaments_played,
                    'wins' => $item->wins,
                ];
            })
            ->toArray();
    }

    /**
     * Получить "Зал славы" - список всех наград
     */
    public function getHallOfFame(?int $clubId = null, ?int $year = null): array
    {
        $query = TournamentAward::with(['user', 'tournament']);

        // Фильтр по клубу
        if ($clubId) {
            $query->whereHas('tournament', function ($q) use ($clubId) {
                $q->where('club_id', $clubId);
            });
        }

        // Фильтр по году
        if ($year) {
            $query->whereHas('tournament', function ($q) use ($year) {
                $q->whereYear('date_start', $year);
            });
        }

        return $query->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('award_type')
            ->map(function ($awards, $type) {
                return [
                    'type' => $type,
                    'type_name' => TournamentAward::AWARD_TYPES[$type] ?? $type,
                    'awards' => $awards->map(function ($award) {
                        return [
                            'user_id' => $award->user_id,
                            'user_name' => $award->user->name,
                            'tournament_id' => $award->tournament_id,
                            'tournament_name' => $award->tournament->name,
                            'date' => $award->tournament->date_start->format('Y-m-d'),
                        ];
                    })->toArray()
                ];
            })
            ->values()
            ->toArray();
    }
}
