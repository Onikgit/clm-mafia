<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;


use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;


class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'contact_info',
        'avatar',
        'password',
        'country_id',
        'city_id',
        'first_name',
        'last_name',
        'phone_number',
        'club_id',
        'telegram',
        'is_active',
        'email_verified_at',
        'email_verification_token',
        'google_id',
        'player_level',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $isSuperAdmin = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function clubMemberships()
    {
        return $this->hasMany(ClubMember::class);
    }

    public function clubJoinRequests()
    {
        return $this->hasMany(ClubRequest::class);
    }

    public function club()
    {
        return $this->belongsTo(Club::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role')->withPivot('club_id');
    }

    // In User.php model
    public function clubs()
    {
        return $this->belongsToMany(Club::class, 'club_members')
            ->using(ClubMember::class);
    }

    public function myClubs()
    {
        return $this->hasMany(Club::class, 'owner_id');
    }

    public function tournamentParticipants()
    {
        return $this->hasMany(TournamentParticipant::class);
    }

    public function tournaments()
    {
        return $this->belongsToMany(Tournament::class, 'tournament_participants')
            ->withTimestamps();
    }
    public function judgeTournaments()
    {
        return $this->belongsToMany(Tournament::class, 'tournament_judges')
            ->withTimestamps();
    }
    public function games()
    {
        return $this->belongsToMany(Game::class, 'game_participants')
            ->withTimestamps();
    }

    public function judgeGames()
    {
        return $this->hasMany(Game::class, 'judge_id');
    }

    public function hasRole($roleSlug, $clubId = null)
    {
        return $this->roles()
            ->where('roles.slug', $roleSlug)
            ->when($clubId, function($query) use ($clubId) {
                $query->where('user_role.club_id', $clubId);
            })
            ->exists();
    }

    public function hasGlobalRole($roleSlug)
    {
        return $this->roles()
            ->where('slug', $roleSlug)
            ->where('scope', 'global')
            ->exists();
    }

    public function hasPermission($permissionSlug, $clubId = null)
    {
        // Супер-админ имеет все права
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Проверяем permissions через роли
        return $this->roles()
            ->whereHas('permissions', function($query) use ($permissionSlug) {
                $query->where('slug', $permissionSlug);
            })
            ->when($clubId, function($query) use ($clubId) {
                // Для клубных ролей проверяем привязку к клубу
                $query->where(function($q) use ($clubId) {
                    $q->where('roles.scope', 'global')
                        ->orWhere('roles.club_id', $clubId);
                });
            })
            ->exists();
    }

    // Проверка на супер-админа
    public function isSuperAdmin()
    {
        if ($this->isSuperAdmin === null) {
            $this->isSuperAdmin = $this->hasGlobalRole('super_admin');
        }

        return $this->isSuperAdmin;
    }

    // Проверка на администратора
    public function isAdmin()
    {
        return $this->hasRole('admin') || $this->isSuperAdmin();
    }

    public function isLeagueDirector()
    {
        return $this->hasRole('league_director') || $this->isAdmin();
    }

    // Проверка на владельца клуба
    public function isClubOwner($clubId)
    {
        $club = Club::find($clubId);
        if ($club) {
            return ($club->owner_id === $this->id) || $this->hasRole('club_owner', $clubId) || $this->isLeagueDirector();
        } else {
            return false;
        }
    }

    // Проверка на администратора клуба
    public function isClubAdmin($clubId)
    {
        return once(function () use ($clubId) {
            return $this->isSuperAdmin() || $this->hasRole('club_admin', $clubId) || $this->isClubOwner($clubId);
        });
    }

    // Проверка на ведущего клуба
    public function isClubHost($clubId)
    {
        return $this->hasRole('club_host', $clubId) || $this->isClubAdmin($clubId);
    }

    // Проверка на организатора игры
    public function isGameOrganizer($clubId)
    {
        return $this->hasRole('game_organizer', $clubId) || $this->isClubHost($clubId);
    }

    // Проверка на организатора турнира
    public function isTournamentOrganizer($clubId)
    {
        return once(function () use ($clubId) {
            return $this->hasRole('tournament_organizer', $clubId) || $this->isClubAdmin($clubId);
        });
    }
    public function isTournamentJudge($tournament)
    {
        return once(function () use ($tournament) {

            $isJudge = $tournament->judges()->where('user_id', $this->id)->exists();

            return $isJudge || $this->isClubAdmin($tournament->club->id);
        });
    }

    // Проверка на главного судью турнира
    public function isTournamentMainJudge($tournament)
    {
        return once(function () use ($tournament) {

            $isMainJudge = $tournament->judges()
                ->where('user_id', $this->id)
                ->wherePivot('type', 'principal_judge')
                ->exists();

            return $isMainJudge || $this->isClubAdmin($tournament->club->id);
        });
    }
    static public function saveAvatar($request, $user = null)
    {
        // Generate random filename with .png extension
        $filename = Str::random(8).'.png';

        $manager = new ImageManager(new Driver());
        $image = $manager->read($request->file('avatar'))
            ->resize(500, 500)
            ->toPng();

        // Save to storage with full path
        Storage::disk('public')->put("avatars/{$filename}", $image);
        if ($user && $user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        return "avatars/{$filename}";
    }

    public function getClubSelector() {
        $memberClubs = $this->clubs()->pluck('clubs.name', 'clubs.id');
        $ownedClubs = $this->myClubs()->pluck('name', 'id');

        $clubs = $memberClubs->union($ownedClubs);
        $clubs->prepend('<empty>', 0);

        return $clubs;
    }

    public function judgedGames(): HasMany
    {
        return $this->hasMany(Game::class, 'judge_id');
    }

    public function getNavLinks() {
        return [
            'self' => ['label' =>'Профиль', 'link' => '/users/profile'],
            'dashboard' => ['label'=>'Управление', 'link'=>'/dashboard'],
            'logout' => ['label' => 'Выйти', 'link' => '/logout'],
        ];
    }

    public function getPlayerInfo()
    {
        $playerInfo = collect([
            [
                'label' => 'Клуб',
                'value' => $this->club?->name,
            ],
            [
                'label' => 'Дата',
                'value' => $this->created_at->format('Y.m.d'),
            ],
            [
                'label' => 'Сыграно игр (К/Ш/Ч/Д/Всего)',
                'value' => $this->getGames() ?? '0 / 0 / 0 / 0 / 0',
            ],
            [
                'label' => 'Сыграно турниров',
                'value' => $this->tournaments()->count() ?? '0',
            ],

        ])->map(function($item) { // Changed from fn() to full function syntax
            return (object)$item;
        });

        return $playerInfo;
    }

    public function getGames() {


        $counts = DB::table('game_participants')
            ->select('role', DB::raw('COUNT(*) as count'))
            ->where('user_id', $this->id)
            ->groupBy('role')
            ->pluck('count', 'role')
            ->toArray();

        $roles = ['citizen',  'sheriff', 'mafia', 'don'];

        $result = [];
        $total = 0;
        foreach ($roles as $role) {
            $result[] = $counts[$role] ?? 0;
            $total += $counts[$role] ?? 0;
        }

        $result[] = $total;

        return implode(' / ', $result);
    }

    /**
     * Получить числовое значение уровня игрока
     */
    public function getPlayerLevelValue(): int
    {
        return Tournament::PLAYER_LEVELS[$this->player_level] ?? 1;
    }

    /**
     * Получить название уровня игрока
     */
    public function getPlayerLevelName(): string
    {
        return Tournament::PLAYER_LEVEL_NAMES[$this->player_level] ?? 'Новичок';
    }

    /**
     * Проверить, может ли игрок участвовать в турнире
     */
    public function canJoinTournament(Tournament $tournament): bool
    {
        $playerLevel = $this->getPlayerLevelValue();
        $requiredLevel = $tournament->getRequiredLevelValue();

        return $playerLevel >= $requiredLevel;
    }

    /**
     * Scope для подсчета рейтинга игроков за указанный год
     * Использует независимые подзапросы для избежания дублирования строк
     */
    public function scopeWithRating($query, int $year)
    {
        $yearEscaped = (int) $year;

        return $query->select([
            'users.*',

            // Подзапрос 1: Сумма турнирных очков
            DB::raw('(
                SELECT COALESCE(SUM(tp.final_score), 0)
                FROM tournament_participants tp
                INNER JOIN tournaments t ON t.id = tp.tournament_id
                WHERE tp.user_id = users.id
                    AND t.type IN ("pro_tournament", "tournament", "minicap")
                    AND YEAR(t.date_start) = ' . $yearEscaped . '
            ) as final_score'),

            // Подзапрос 2: Количество турниров
            DB::raw('(
                SELECT COUNT(DISTINCT tp.tournament_id)
                FROM tournament_participants tp
                INNER JOIN tournaments t ON t.id = tp.tournament_id
                WHERE tp.user_id = users.id
                    AND t.type IN ("pro_tournament", "tournament", "minicap")
                    AND YEAR(t.date_start) = ' . $yearEscaped . '
            ) as tournaments_count'),

            // Подзапрос 3: Количество завершенных игр
            DB::raw('(
                SELECT COUNT(DISTINCT gp.game_id)
                FROM game_participants gp
                INNER JOIN games g ON g.id = gp.game_id
                INNER JOIN events e ON e.id = g.event_id
                INNER JOIN tournaments t ON t.id = e.tournament_id
                WHERE gp.user_id = users.id
                    AND g.is_finished = 1
                    AND YEAR(t.date_start) = ' . $yearEscaped . '
            ) as games_count')
        ]);
    }

    /**
     * Получить рейтинг пользователей с кешированием
     * TTL задается в .env через CACHE_TTL (по умолчанию 300 секунд)
     */
    public static function getRatingCached(int $year)
    {
        $cacheKey = "users_rating_{$year}";

        return Cache::remember($cacheKey, config('cache.ttl'), function () use ($year) {
            return self::withRating($year)->get();
        });
    }

}
