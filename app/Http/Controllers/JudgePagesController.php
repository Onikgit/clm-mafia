<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class JudgePagesController extends Controller
{
    /**
     * Display a listing of judges.
     */
    public function index()
    {
        // Получаем всех пользователей, которые судили хотя бы один турнир
        $judges = User::whereHas('judgeTournaments')
            ->with(['country', 'club'])
            ->withCount('judgeTournaments')
            ->latest()
            ->paginate(30);

        return view('judges.index', [
            'judges' => $judges,
        ]);
    }
}
