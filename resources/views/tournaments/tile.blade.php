<div class="tile">
    <div class="title-wrapper tournament-banner"
         @if($tournament->banner)
             style="--clm-background-image: url('{{ asset('storage/' . $tournament->banner) }}')"
         @endif
    >
{{--        <div class="component-4">--}}
{{--            <div class="div">Регистрация</div>--}}
{{--        </div>--}}
    </div>
    <div class="details-wrapper">
        <div class="details">
            <div class="tournament-name">{{ $tournament->name }}</div>
            <div class="tournament-description">{{ $tournament->description ?? '' }}</div>
            <div class="frame-container">
                <div class="group">
                    <div class="detail-label">Клуб:</div>
                    <div class="detail-value">{{ $tournament->club->name }}</div>
                </div>
                <div class="group">
                    <div class="detail-label">Участники (Квота / Заявки / Одобрено):</div>
                    <div class="detail-value">{{ $tournament->players_quota ?? 0 }} / {{ $tournament->joinRequests()->where('status','pending')->count() ?? 0}} / {{ $tournament->participants->count() ?? 0 }}  игроков</div>
                </div>
                <div class="group">
                    <div class="detail-label">Период:</div>
                    <div class="detail-value">{{ $tournament->date_start_display }} - {{ $tournament->date_end_display }}</div>
                </div>
                <div class="group">
                    <div class="detail-label">Призовой фонд:</div>
                    <div class="detail-value">{{ $tournament->prize }}</div>
                </div>
                <div class="group">
                    <div class="detail-label">Требуемый уровень:</div>
                    <div class="detail-value">{{ $tournament->getRequiredLevelName() }}</div>
                </div>
            </div>
        </div>
        <div class="tournament-buttons-wrapper">
            <a href="/tournaments/{{ $tournament->id }}" class="btn view-btn">
                <div class="">Подробнее</div>
            </a>
            @if($tournament->canUserJoin(auth()->user()))
                <a href="/tournaments/{{ $tournament->id }}?tab=requests" class="btn btn-orange register-btn">
                    <div class="">Регистрация</div>
                </a>
            @else
                <span class="btn btn-reg" style="opacity: 0.8; cursor: not-allowed; width: 100%;" title="Требуется уровень: {{ $tournament->getRequiredLevelName() }}">
                    <div class="">Требуется уровень: {{ $tournament->getRequiredLevelName() }}</div>
                </span>
            @endif
        </div>
    </div>
</div>
