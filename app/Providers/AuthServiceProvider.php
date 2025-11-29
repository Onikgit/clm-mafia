<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use App\Models\ClubRequest;
use App\Policies\ClubRequestPolicy;
use App\Models\Club;
use App\Policies\ClubPolicy;
use App\Models\Role;
use App\Policies\RolePolicy;
use App\Models\User;
use App\Models\Tournament;


class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        ClubRequest::class => ClubRequestPolicy::class,
        Club::class => ClubPolicy::class,
        Role::class => RolePolicy::class,
    ];

    public function boot()
    {
        $this->registerPolicies();
        Gate::define('manage_tournament', function (User $user, Tournament $tournament) {
            return $user->isAdmin() || $user->isTournamentOrganizer($tournament->club_id);
        });

        Gate::define('host_game', function (User $user, Tournament $tournament) {
            return $user->isTournamentJudge($tournament);
        });

        Gate::define('calculate_scores', function (User $user, Tournament $tournament) {
            // Доступ: главный судья, админ или супер-админ (через isAdmin)
            return $user->isTournamentMainJudge($tournament) || $user->isAdmin();
        });

//        Gate::define('manage_club', function (User $user, Club $club) {
//            dd('test manage_club');
//            return $user->isClubAdmin($club->id);
//        });



        // Optional: Define additional gates here if needed
    }
}
