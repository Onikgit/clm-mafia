<?php

namespace App\Services;

use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\TournamentAward;
use App\Models\TournamentPoint;
use App\Models\Game;
use App\Models\GameParticipant;
use Illuminate\Support\Facades\DB;

class TournamentResultsService
{
    /**
     * Подсчитать финальные результаты турнира
     * Вызывается при нажатии кнопки "Подсчитать результаты"
     */
    public function calculateFinalResults(Tournament $tournament): void
    {
        DB::transaction(function () use ($tournament) {
            // 1. Получить всех участников с их текущими очками
            $participants = TournamentParticipant::where('tournament_id', $tournament->id)
                ->orderByDesc('total_score')
                ->get();

            if ($participants->isEmpty()) {
                return;
            }

            // 2. Определить финальные места с учетом равенства очков
            $currentPlace = 1;
            $previousScore = null;
            $sameScoreCount = 0;

            foreach ($participants as $index => $participant) {
                if ($previousScore !== null && $participant->total_score < $previousScore) {
                    $currentPlace = $index + 1;
                }

                $participant->final_place = $currentPlace;
                $previousScore = $participant->total_score;
                $participant->save();
            }

            // 3. Определить размер сетки и присвоить турнирные очки
            $this->assignTournamentPoints($tournament, $participants);

            // 4. Создать награды
            $this->createAwards($tournament, $participants);
        });
    }

    /**
     * Присвоить турнирные очки по таблице градации
     */
    protected function assignTournamentPoints(Tournament $tournament, $participants): void
    {
        $pointsSystem = TournamentPoint::getActiveSystem();
        if (!$pointsSystem) {
            return;
        }

        // Определить размер сетки
        $participantsCount = $participants->count();
        $gridSize = TournamentPoint::determineGridSize($participantsCount);

        // Присвоить очки каждому участнику
        foreach ($participants as $participant) {
            if ($participant->final_place) {
                $points = $pointsSystem->getPointsForPlace($participant->final_place, $gridSize);
                $participant->final_score = $points;
                $participant->save();
            }
        }
    }

    /**
     * Создать награды для турнира
     */
    protected function createAwards(Tournament $tournament, $participants): void
    {
        // Удалить старые награды если пересчитываем
        TournamentAward::where('tournament_id', $tournament->id)->delete();

        if ($participants->isEmpty()) {
            return;
        }

        // 1. Победитель(и) - все с final_place = 1
        $winners = $participants->where('final_place', 1);
        foreach ($winners as $winner) {
            TournamentAward::create([
                'tournament_id' => $tournament->id,
                'user_id' => $winner->user_id,
                'award_type' => 'winner',
                'position' => 1
            ]);
        }

        // 2. Лучший красный
        $bestRed = $participants
            ->where('red_games', '>', 0)
                //$p = текущий участник
                //$p содержит поля участника:
                //	•	$p->user_id
                //	•	$p->name
                //	•	$p->total_score
                //	•	$p->red_games
                //	•	$p->black_games
                //	•	$p->mvp_count
                //	•	$p->first_killed_count
                //	•	$p->final_place
                //	•	и т.д.
            ->sortByDesc(function ($p) {
                // Критерий: наибольший total_score среди тех, кто играл за красных
                return $p->total_score / max($p->red_games, 1);
            })
            ->first();

        if ($bestRed) {
            TournamentAward::create([
                'tournament_id' => $tournament->id,
                'user_id' => $bestRed->user_id,
                'award_type' => 'best_red',
                'position' => 1
            ]);
        }

        // 3. Лучший черный
        $bestBlack = $participants
            ->where('black_games', '>', 0)
            ->sortByDesc(function ($p) {
                // Критерий: наибольший total_score среди тех, кто играл за черных
                return $p->total_score / max($p->black_games, 1);
            })
            ->first();

        if ($bestBlack) {
            TournamentAward::create([
                'tournament_id' => $tournament->id,
                'user_id' => $bestBlack->user_id,
                'award_type' => 'best_black',
                'position' => 1
            ]);
        }

        // 4. MVP турнира (игрок с наибольшим mvp_count)
        $mvp = $participants
            ->where('mvp_count', '>', 0)
            ->sortByDesc('mvp_count')
            ->first();

        if ($mvp) {
            TournamentAward::create([
                'tournament_id' => $tournament->id,
                'user_id' => $mvp->user_id,
                'award_type' => 'mvp',
                'position' => 1
            ]);
        }

        // 5. Most Killed First
        $mostKilledFirst = $participants
            ->where('first_killed_count', '>', 0)
            ->sortByDesc('first_killed_count')
            ->first();

        if ($mostKilledFirst) {
            TournamentAward::create([
                'tournament_id' => $tournament->id,
                'user_id' => $mostKilledFirst->user_id,
                'award_type' => 'most_killed_first',
                'position' => 1
            ]);
        }
    }

    /**
     * Пересчитать все результаты турнира заново
     * (например, после изменения результатов игр)
     */
    public function recalculateAll(Tournament $tournament): void
    {
        // Пересчитать статистику всех участников
        $participants = TournamentParticipant::where('tournament_id', $tournament->id)->get();
        foreach ($participants as $participant) {
            $participant->updateStatistics();
        }

        // Пересчитать финальные результаты
        $this->calculateFinalResults($tournament);
    }

    /**
     * Проверить и пересчитать результаты турнира с обновлением флагов подсчета
     * Используется при нажатии кнопки "Подсчитать результаты"
     *
     * Последовательность:
     * 1. Пересчитать статистику всех участников (с текущими флагами)
     * 2. Рассчитать финальные места и баллы
     * 3. Установить score_count_flag='1' для игр, которые еще не учтены
     */
    public function calculateScores(Tournament $tournament): array
    {
        return DB::transaction(function () use ($tournament) {
            $stats = [
                'participants_updated' => 0,
                'flags_set' => 0,
            ];

            // 1. СНАЧАЛА пересчитываем статистику всех участников
            $participants = TournamentParticipant::where('tournament_id', $tournament->id)->get();
            foreach ($participants as $participant) {
                $participant->updateStatistics();
            }
            $stats['participants_updated'] = $participants->count();

            // 2. ПОСЛЕ успешного пересчета - рассчитываем финальные места и баллы
            $this->calculateFinalResults($tournament);

            // 3. И ТОЛЬКО ТЕПЕРЬ устанавливаем флаги для игр текущего турнира
            // Используем JOIN чтобы избежать N+1 проблемы
            $flagsSet = DB::table('game_participants')
                ->join('games', 'games.id', '=', 'game_participants.game_id')
                ->join('events', 'events.id', '=', 'games.event_id')
                ->where('events.tournament_id', $tournament->id)
                ->where('games.is_finished', 1)
                ->where('game_participants.score_count_flag', '0')
                ->whereNotNull('game_participants.score_total')
                ->update(['game_participants.score_count_flag' => '1']);

            $stats['flags_set'] = $flagsSet;

            return $stats;
        });
    }
}
