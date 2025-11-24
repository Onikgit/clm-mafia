<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Tournament extends Model
{
    use HasFactory;

    // Типы турниров
    const TYPES = [
        'club_tournament_game' => 'Клубная турнирная игра',
        'club_fan_game' => 'Клубная фан-игра',
        'minicap' => 'Миникап (10 человек)',
        'tournament' => 'Турнир (Любительский)',
        'pro_tournament' => 'Турнир (Pro)',
    ];

    // Уровни игроков
    const PLAYER_LEVELS = [
        'beginner' => 1,
        'amateur' => 2,
        'pro' => 3,
    ];

    const PLAYER_LEVEL_NAMES = [
        'beginner' => 'Новичок',
        'amateur' => 'Любитель',
        'pro' => 'Профи',
    ];

    const PHASES = [
        'draft' => 'Черновик',
        'registration' => 'Регистрация',
        'qualifying' => 'Квалификация',
        'finals' => 'Финалы',
        'closed' => 'Закрыт',
        'cancelled' => 'Отменен',
        'finished' => 'Завершен',
        'in_progress' => 'В процессе',
        'draft' => 'Черновик',

    ];

    protected $fillable = [
        'club_id',
        'name',
        'date_start',
        'date_end',
        'location',
        'logo',
        'banner',
        'stream_banner',
        'quota',
        'description',
        'duration',
        'players_quota',
        'games_quota',
        'prize',
        'participation_fee',
        'phase',
        'required_level',
        'type'
    ];

    protected $casts = [
        'date_start' => 'date',
        'date_end' => 'date',
        'prize' => 'decimal:2',
        'participation_fee' => 'decimal:2'
    ];

    public function getDateStartDisplayAttribute()
    {
        return $this->date_start->format('Y-m-d'); // or ->toDateString()
    }

    public function getDateEndDisplayAttribute()
    {
        return $this->date_end->format('Y-m-d'); // or ->toDateString()
    }

    public function getDurationAttribute()
    {
        return $this->date_start->diffInDays($this->date_end) + 1;
    }
    public function club()
    {
        return $this->belongsTo(Club::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'tournament_participants');
    }

    // В Tournament.php
    public function forbiddenCouples()
    {
        return $this->hasMany(TournamentCouple::class);
    }

// Метод для проверки запрещенной пары
    public function isForbiddenCouple($user1Id, $user2Id)
    {
        return $this->forbiddenCouples()
            ->where(function ($query) use ($user1Id, $user2Id) {
                $query->where('user1_id', $user1Id)->where('user2_id', $user2Id)
                    ->orWhere('user1_id', $user2Id)->where('user2_id', $user1Id);
            })
            ->exists();
    }

// Метод для добавления запрещенной пары
    public function addForbiddenCouple($user1Id, $user2Id, $reason = null)
    {
        return $this->forbiddenCouples()->create([
            'user1_id' => min($user1Id, $user2Id), // Всегда храним меньший ID первым
            'user2_id' => max($user1Id, $user2Id),
            'reason' => $reason
        ]);
    }

    public function judges()
    {
        return $this->belongsToMany(User::class, 'tournament_judges')
            ->withPivot('type');
    }

    public function joinRequests()
    {
        return $this->morphMany(Request::class, 'target')
            ->whereHas('type', fn($q) => $q->where('slug', 'tournament_join'));
    }

    public function getTournamentInfo()
    {
        $tournamentInfo = collect([
            [
                'label' => 'Клуб',
                'value' => $this->club->name,
            ],
            [
                'label' => 'Локация',
                'value' => $this->location,
            ],
            [
                'label' => 'Дата',
                'value' => $this->date_start_display,
            ],
            [
                'label' => 'Длительность',
                'value' => $this->duration ?? 1,
            ],
            [
                'label' => 'Квота игроков',
                'value' => $this->players_quota,
            ],
            [
                'label' => 'Количество игр',
                'value' => $this->games_quota,
            ],
            [
                'label' => 'Взнос за участие',
                'value' => $this->participation_fee,
            ],
            [
                'label' => 'Текущая фаза',
                'value' => $this->phase,
            ],

        ])->map(function($item) { // Changed from fn() to full function syntax
            return (object)$item;
        });

        return $tournamentInfo;
    }

    public function isParticipant($userId)
    {
        return $this->participants()->where('user_id', $userId)->exists();
    }

    public function hasJoinRequest($userId)
    {
        return $this->joinRequests()->where('applicant_id', $userId)->exists();
    }

    public function getUserStatus($userId)
    {
        if ($this->isParticipant($userId)) {
            return 'participant';
        }

        if ($this->hasJoinRequest($userId)) {
            return $this->joinRequests()->where('applicant_id', $userId)->get()->first()->status;
        }

        return 'not_joined';
    }

    public function getResultsTable() {

        $stats = TournamentParticipant::select([
            'tournament_participants.user_id',
            'users.name as name',
            'users.avatar as avatar',
            DB::raw('COUNT(DISTINCT game_participants.game_id) as games_played'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.role = "citizen" THEN game_participants.game_id END) as citizen_games'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.role = "mafia" THEN game_participants.game_id END) as mafia_games'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.role = "don" THEN game_participants.game_id END) as don_games'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.role = "sheriff" THEN game_participants.game_id END) as sheriff_games'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.score_base = 1 THEN game_participants.id END) as wins'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.score_base = 1 AND game_participants.role = "citizen" THEN game_participants.id END) as citizen_wins'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.score_base = 1 AND game_participants.role = "mafia" THEN game_participants.id END) as mafia_wins'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.score_base = 1 AND game_participants.role = "don" THEN game_participants.id END) as don_wins'),
            DB::raw('COUNT(DISTINCT CASE WHEN game_participants.score_base = 1 AND game_participants.role = "sheriff" THEN game_participants.id END) as sheriff_wins'),
//            DB::raw('SUM(CASE WHEN (game_participants.score_base = 1 and game_participants.role = "don") THEN 1 ELSE 0 END) as don_wins'),
//            DB::raw('SUM(CASE WHEN (game_participants.score_base = 1 and game_participants.role = "sheriff") THEN 1 ELSE 0 END) as sheriff_wins'),
            DB::raw('SUM(game_participants.score_1) as score_1'),
            DB::raw('SUM(game_participants.score_2) as score_2'),
            DB::raw('SUM(game_participants.score_3) as score_3'),
            DB::raw('SUM(game_participants.score_4) as score_4'),
            DB::raw('SUM(game_participants.score_5) as score_5'),
            DB::raw('SUM(game_participants.score_total) as score_total'),
            DB::raw('COUNT(DISTINCT CASE
                WHEN JSON_UNQUOTE(JSON_EXTRACT(games.props, \'$."first-kill"\')) = game_participants.slot
                THEN game_participants.id END
            ) as first_kills'),
            DB::raw('COUNT(DISTINCT CASE
                WHEN JSON_UNQUOTE(JSON_EXTRACT(games.props, \'$."first-kill"\')) = game_participants.slot
                AND game_participants.score_base < 1
                THEN game_participants.id END
            ) as ci_apply')
        ])
            ->join('users', 'tournament_participants.user_id', '=', 'users.id')
            ->leftJoin('events', 'events.tournament_id', '=', 'tournament_participants.tournament_id')
            ->leftJoin('games', 'games.event_id', '=', 'events.id')
            ->leftJoin('game_participants', function($join) {
                $join->on('game_participants.game_id', '=', 'games.id')
                    ->on('game_participants.user_id', '=', 'tournament_participants.user_id');
            })
            ->where('tournament_participants.tournament_id', $this->id)
            ->groupBy('tournament_participants.user_id', 'users.name')
            ->orderByDesc('score_total')
            ->get();

        // Загружаем награды отдельным запросом
        $awards = $this->getParticipantsAwards();

        $stats->each(function ($participant) use ($awards) {
            if (($participant->citizen_games + $participant->sheriff_games)>0) {
                $ci = $participant->first_kills / ($participant->citizen_games + $participant->sheriff_games);
                $ci = round($ci * $participant->ci_apply, 2);
                $ci = ($ci<=0.4) ? $ci : 0.4;
            } else {
                $ci = 0;
            }

            $participant->ci = $ci;
            $participant->score_total = $participant->score_total + $ci;

            // Добавляем награды участнику
            $participant->awards = $awards[$participant->user_id] ?? null;
        });

        return $stats;
    }

    /**
     * Получить награды участников турнира
     */
    private function getParticipantsAwards()
    {
        return DB::table('tournament_awards')
            ->where('tournament_id', $this->id)
            ->select('user_id', DB::raw('GROUP_CONCAT(award_type) as awards'))
            ->groupBy('user_id')
            ->pluck('awards', 'user_id')
            ->toArray();
    }

    /**
     * Получить числовое значение требуемого уровня
     */
    public function getRequiredLevelValue(): int
    {
        return self::PLAYER_LEVELS[$this->required_level] ?? 1;
    }

    /**
     * Получить название требуемого уровня
     */
    public function getRequiredLevelName(): string
    {
        return self::PLAYER_LEVEL_NAMES[$this->required_level] ?? 'Новичок';
    }

    /**
     * Получить название типа турнира
     */
    public function getTypeName(): string
    {
        return self::TYPES[$this->type] ?? 'Турнир';
    }

    /**
     * Проверить, может ли игрок участвовать в турнире
     */
    public function canUserJoin(User $user): bool
    {
        return $user->canJoinTournament($this);
    }

    /**
     * Получить баллы турнира за занятое место
     */
    public function getPointsForPlace(int $place): float
    {
        $pointsSystem = TournamentPoint::getActiveSystem();
        if (!$pointsSystem) {
            return 0;
        }

        $participantsCount = $this->participants()->count();
        $gridSize = TournamentPoint::determineGridSize($participantsCount);

        return $pointsSystem->getPointsForPlace($place, $gridSize);
    }

    /**
     * Получить требуемый уровень по типу турнира
     */
    public static function getDefaultRequiredLevel(string $type): string
    {
        $mapping = [
            'club_tournament_game' => 'beginner',
            'club_fan_game' => 'beginner',
            'minicap' => 'beginner',
            'tournament' => 'amateur',
            'pro_tournament' => 'pro',
        ];

        return $mapping[$type] ?? 'beginner';
    }

    /**
     * Scope для фильтрации турниров типов, учитываемых в рейтинге
     */
    public function scopeRatedTypes($query)
    {
        return $query->whereIn('type', ['pro_tournament', 'tournament', 'minicap']);
    }

    /**
     * Scope для фильтрации турниров по году
     */
    public function scopeByYear($query, int $year)
    {
        return $query->whereYear('date_start', $year);
    }

}
