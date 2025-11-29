<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\Country;
use App\Models\City;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('super_admin', Role::class);
        $users = User::latest()->paginate(10);

        $cols = collect([
            [
                'name' => 'Никнейм',
                'class' => 'w-10',
                'prop' => 'name'
            ],
//            [
//                'name' => 'Почта',
//                'class' => 'w-10',
//                'prop' => 'email'
//            ],
            [
                'name' => 'Роли',
                'class' => 'w-20',
                'prop' => 'roles'
            ],
            [
                'name' => 'Выдать роль',
                'class' => 'inline-btn w-5',
                'prop' => 'btn',
                'icon' => 'add_moderator',
                'endpoint' => route('users.roles.assign', '%s'),
                'ajax' => true,
            ],
            [
                'name' => 'Действия',
                'class' => 'w-10',
                'prop' => 'actions',
                'ajax' => true,
            ],

        ])->map(fn($item) => (object)$item);

        $sidebarMenu = SuperAdminController::getSidebarMenu('users');
        return view('users.index', [
            'sidebarMenu' => $sidebarMenu,
            ...compact('users'),
            'cols' => $cols
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
//        $this->authorize('super_admin', Role::class);
        $layout = request()->header('X-Ajax-Request') ? 'layouts.ajax' : 'layouts.dashboard';

        $user = auth()->user();
        $clubSelector = $user->getClubSelector();
        $countrySelector = Country::getCountrySelector();
        $citySelector = City::getCitySelector();
        $sidebarMenu = SuperAdminController::getSidebarMenu('users');
        return view('users.show', [
            'layout' => $layout,
            'sidebarMenu' => $sidebarMenu,
            'clubSelector' => $clubSelector,
            'countrySelector' => $countrySelector,
            'citySelector' => $citySelector,
            'playerLevels' => \App\Models\Tournament::PLAYER_LEVEL_NAMES,
            'styles' => ['user-show.css'],
            'user' => new User(),
            'mode' => 'create'
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'player_level' => 'required|string|in:beginner,amateur,pro'
        ]);

        $validatedData =
        [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'player_level' => $request->player_level ?? 'beginner',
        ];

        if ($request->hasFile('avatar')) {
            $validatedData['avatar'] = User::saveAvatar($request, );
        }

        User::create($validatedData);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        $layout = request()->header('X-Ajax-Request') ? 'layouts.ajax' : 'layouts.dashboard';
        $clubSelector = Club::getClubSelector();
        $citySelector = City::getCitySelector();
        $countrySelector = Country::getCountrySelector();
        $sidebarMenu = SuperAdminController::getSidebarMenu('users');
        return view('users.show', [
            ...compact('user'),
            'layout' => $layout,
            'sidebarMenu' => $sidebarMenu,
            'clubSelector' => $clubSelector,
            'citySelector' => $citySelector,
            'countrySelector' => $countrySelector,
            'playerLevels' => \App\Models\Tournament::PLAYER_LEVEL_NAMES,
            'styles' => ['user-show.css'],
            'countries' => Country::all(),
            'cities' => City::all(),
            'mode' => 'show'
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $layout = request()->header('X-Ajax-Request') ? 'layouts.ajax' : 'layouts.dashboard';
        $clubSelector = Club::getClubSelector();
        $citySelector = City::getCitySelector();
        $countrySelector = Country::getCountrySelector();
        $sidebarMenu = SuperAdminController::getSidebarMenu('users');
//        return view('users.edit', [

        return view('users.show', [
            ...compact('user'),
            'layout' => $layout,
            'sidebarMenu' => $sidebarMenu,
            'clubSelector' => $clubSelector,
            'citySelector' => $citySelector,
            'countrySelector' => $countrySelector,
            'playerLevels' => \App\Models\Tournament::PLAYER_LEVEL_NAMES,
//            'styles' => ['user-edit.css'],
            'styles' => ['user-show.css'],
            'mode' => 'edit',
        ]);
    }

    public function profile()
    {
        $layout = request()->header('X-Ajax-Request') ? 'layouts.ajax' : 'layouts.app';
        $user = auth()->user();
        $clubSelector = $user->getClubSelector();
        $countrySelector = Country::getCountrySelector();
        $citySelector = City::getCitySelector();
        $sidebarMenu = SuperAdminController::getSidebarMenu('users');

        return view('users.show', [
            'sidebarMenu' => $sidebarMenu,
            'clubSelector' => $clubSelector,
            'countrySelector' => $countrySelector,
            'citySelector' => $citySelector,
            'playerLevels' => \App\Models\Tournament::PLAYER_LEVEL_NAMES,
            'layout' => $layout,
            'userListLink' => route('players.index'),
            ...compact('user'),
            'styles' => ['user-show.css'],
            'mode' => 'edit',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {

        if(!(auth()->user()->isSuperAdmin() || auth()->user()->id == $user->id)) {
            throw new \Exception('You are not allowed to update this user.');
        }
//        dd('update... oops... 199');
//        dd($request->all());
        $request->merge([
            'club_id' => ($request->club_id == 0 || $request->club_id == 'null' )? null : $request->club_id
        ]);
        $validated = $request->validate([
            'name' => 'required|string|max:64',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'contact_info' => 'nullable|string|max:255',
//            'password' => 'nullable|min:8|confirmed',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'club_id' => 'nullable|exists:clubs,id',
            'first_name' => 'nullable|string|max:32',
            'last_name' => 'nullable|string|max:32',
//            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        // Только админы могут изменять player_level
        if (auth()->user()->isSuperAdmin() || auth()->user()->isAdmin()) {
            $validated['player_level'] = $request->validate([
                'player_level' => 'required|string|in:beginner,amateur,pro'
            ])['player_level'];
        }

        $validated['club_id'] = $validated['club_id'] == 0 ? null : $validated['club_id'];

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = User::saveAvatar($request, $user);
        }

        $user->update($validated);
        return redirect()->route('players.index')->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }

    public function management()
    {
        $users = User::latest()->paginate(10);
        $fakes = collect([
            (object)[
                'name' => 'AdminUser',
                'email' => 'admin@clm.com',
                'avatar' => '%7Bself::AVATARS_DIR%7D/b322Ftpo.png',
                'roles' => 'Адинистратор',
                'status' => 'Активный',
                'rating' => '2950',
                'reg_date' => '2023-01-01',
                'last_activity' => '2023-01-02',
            ],
            (object)[
                'name' => 'MafiaJudge',
                'email' => 'judge@clm.com',
                'avatar' => '%7Bself::AVATARS_DIR%7D/b322Ftpo.png',
                'roles' => 'Судья',
                'status' => 'Активный',
                'rating' => '3120',
                'reg_date' => '2024-07-01',
                'last_activity' => '2024-07-02',
            ],

            (object)[
                'name' => 'NewbiePlayer',
                'email' => 'player@clm.com',
                'avatar' => null,
                'roles' => 'Игрок',
                'status' => 'Заблокирован',
                'rating' => '387',
                'reg_date' => '2025-01-01',
                'last_activity' => '2025-01-02',
            ],
        ]);
        return view('users.management', [
            ...compact('users'),
            ...compact('fakes'),
            'noFooter' => true,
            'styles' => ['user-management.css']
        ] );
    }

    public function searchUsers(Request $request)
    {
        $users = User::query()
            ->where('name', 'like', "%{$request->input('query')}%")
            ->limit(10)
            ->get(['id', 'name']);

        return response()->json($users); // Sets Content-Type: application/json
    }
}
