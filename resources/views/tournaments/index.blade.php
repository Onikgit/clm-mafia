@extends('layouts.app')

@section('content')
    <div class="content-main">
        <div class="tournaments-div">
            <div class="club-menu">
                <a href="{{ route('tournaments.index', ['period' => 'upcoming']) }}" class="menu-item {{ request('period') === 'upcoming' || !request()->has('period') ? 'active' : '' }}">
                    {{__('tournaments.upcoming')}}
                </a>
                <a href="{{ route('tournaments.index', ['period' => 'past']) }}" class="menu-item {{ request('period') === 'past' ? 'active' : '' }}">
                    {{__('tournaments.past')}}
                </a>
            </div>
        </div>
        <div class="tiles gap-2">
            @foreach($tournaments as $tournament)
                @include('tournaments.tile', ['tournament' => $tournament])
            @endforeach
        </div>
        @if($tournaments->hasPages())
            <div class="pagination">
                {{ $tournaments->links() }}
            </div>
        @endif
    </div>
@endsection
