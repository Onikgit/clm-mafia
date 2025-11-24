@extends('layouts.app')

@section('content')

        <div class="content-main clubs-parent">
{{--            <b class="b">Клубы</b>--}}
{{--            <div class="div7">Найдите свой клуб или создайте новый</div>--}}
{{--            <div class="search">--}}
{{--                <div class="auto-layout-horizontal5">--}}
{{--                    <div class="div8">Поиск клубов по названию или городу...</div>--}}
{{--                </div>--}}
{{--                <div class="auto-layout-horizontal6">--}}
{{--                    <div class="auto-layout-horizontal7">--}}
{{--                        <div class="div8">По рейтингу</div>--}}
{{--                        <img class="vector-icon1" alt="" src="Vector.svg">--}}

{{--                    </div>--}}
{{--                </div>--}}
{{--            </div>--}}
            <div class="flex-row gap-1 mb-2">
                <form method="GET" action="{{ route('clubs.index') }}" class="flex-row gap-1">
                    <label for="year">Год:</label>
                    <select name="year" id="year" onchange="this.form.submit()">
                        @for($y = date('Y'); $y >= 2020; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
            </div>
            <div class="frame-parent">
                @foreach($clubs as $club)
                    <div class="club-row">
                        <div class="frame-group">
                            <div class="frame-container">
                                <div class="image-parent">
                                    <img class="image-icon"
                                         alt=""
                                         src="{{ asset('storage/' . $club->avatar) ?? 'img/clm-logo.svg' }}"
                                         onerror="this.onerror=null; this.src='/img/no-club.svg';"
                                    >

                                    <div class="mafia-masters-parent">
                                        <div class="club-name">{{ $club->name }}</div>
                                        <div class="container">
                                            <div class="club-city">{{ $club->city->name ?? 'New York' }}</div>
                                            <div class="div11">•</div>
                                            <div class="div12">{{ $club->members_count ?? 0 }} участников</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="frame-div">
                                    <div class="club-rate">{{ number_format($club->rating ?? 0, 2) }}</div>
                                    <div class="rating-label">рейтинг</div>
                                </div>
                            </div>
                            <div class="frame-parent1">

                                    <div class="btn "
                                         @if(!auth()->user()->clubs->contains($club))
                                             style="--clm-btn: #ff9000;"
                                         @else
                                             style="--clm-btn: #10b981;"
                                         @endif

                                    ><a href="{{ route('clubs.show', $club) }}?tab=members">Участники</a></div>

                                <div class="btn">
                                    <a href="{{ route('clubs.show', $club) }}">Подробнее</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                @if($clubs->hasPages())
                    <div class="pagination">
                        {{ $clubs->links() }}
                    </div>
                @endif

                <div class="parent3">
                    <b class="b1">Создать свой клуб</b>
                    <div class="div24">Соберите команду единомышленников и участвуйте в турнирах вместе</div>
                    <div class="frame-parent5">
                        <div class="wrapper3 btn">
                            <div class="div8"><a href="{{ route('clubs.create') }}">Создать клуб</a></div>
                        </div>
                        <div class="wrapper4">
                            <div class="div8">Узнать больше</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

@endsection

@push('styles')
<style>
    .flex-row.gap-1.mb-2 {
        margin-bottom: 20px;
        align-items: center;
    }

    .flex-row.gap-1.mb-2 label {
        color: #fff;
        font-size: 16px;
        font-weight: 500;
    }

    .flex-row.gap-1.mb-2 select {
        background-color: #1a1a1a;
        color: #fff;
        border: 1px solid #333;
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 16px;
        cursor: pointer;
        outline: none;
        transition: all 0.3s ease;
    }

    .flex-row.gap-1.mb-2 select:hover {
        border-color: #ff9000;
        background-color: #252525;
    }

    .flex-row.gap-1.mb-2 select:focus {
        border-color: #ff9000;
        box-shadow: 0 0 0 3px rgba(255, 144, 0, 0.1);
    }

    .flex-row.gap-1.mb-2 select option {
        background-color: #1a1a1a;
        color: #fff;
        padding: 8px;
    }
</style>
@endpush
