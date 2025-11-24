@extends($layout ?: 'layouts.app')

@section('content')
    <div class="content-main">
        @if($tournament->canUserJoin(auth()->user()))
            <div>Подать заявку?</div>
            <form id="tournament-application-form" action="{{ route('tournaments.requests.store', [$tournament]) }}" method="POST">
                @csrf
                <input type="hidden" name="tournament_id" value="{{ $tournament->id }}">

                <button class="hidden" type="submit">Save</button>
            </form>
            <div class="flex-row ">
                <div class="flex items-center justify-between gap-2">

                    <span class="btn"
                          x-data
                          @click="document.getElementById('tournament-application-form').submit()">Зарегистрироваться</span>

                </div>
            </div>
        @else
            <div class="flex-column gap-1">
                <div style="color: #ff6b6b;">Ваш уровень недостаточен для участия в этом турнире</div>
                <div>Ваш уровень: <strong>{{ auth()->user()->getPlayerLevelName() }}</strong></div>
                <div>Требуется: <strong>{{ $tournament->getRequiredLevelName() }}</strong></div>
            </div>
        @endif
    </div>
@endsection
