@extends('layouts.app')

@section('content')
    <div class="tournament-view flex-start gap-2">
        <div class="clm-border w-80 tournament-banner">
            <div class="flex-row gap-2 space-between w100">
                <div class="flex">
                    <h1>Судьи</h1>
                </div>
            </div>

            <div class="data" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                @forelse($judges as $judge)
                    <div class="user-row">
                        <div class="">
                            @if($judge->avatar)
                                <div class="user-avatar">
                                    <a href="/users/{{ $judge->id }}">
                                        <img src="{{ asset('storage/' . $judge->avatar) }}">
                                    </a>
                                </div>
                            @else
                                <div class="user-avatar">
                                    <a href="/users/{{ $judge->id }}">
                                        <img src="/img/no-avatar.svg">
                                    </a>
                                </div>
                            @endif
                        </div>
                        <div class="user-details">
                            <div class="div23">{{ $judge->name }}</div>
                            <div class="div24">
                                @if($judge->country)
                                    {{ $judge->country->name }}
                                @endif
                                @if($judge->club)
                                    • <a href="/clubs/{{ $judge->club->id }}">{{ $judge->club->name }}</a>
                                @endif
                                @if($judge->country || $judge->club)
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state" style="grid-column: 1 / -1;">
                        <p>Судей не найдено</p>
                    </div>
                @endforelse
            </div>

            @if($judges->hasPages())
                <div class="pagination-wrapper">
                    {{ $judges->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
