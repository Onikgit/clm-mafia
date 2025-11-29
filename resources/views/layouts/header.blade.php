<!-- {{ env('APP_ENV') }} -->
<header>
    <span class="home-logo">
        <a href="/" >
            <img src="/img/clm-logo.png" alt="CLM">
        </a>
    </span>

    <nav class="main-nav">
        <span class="menu-item {{ request()->is('clubs*') ? 'active' : '' }}">
        <a href="/clubs">{{__('clm.clubs')}}</a>
        </span>
        <span class="menu-item {{ request()->is('players*') ? 'active' : '' }}">
        <a href="/players ">{{__('clm.users')}}</a>
        </span>
        <span class="menu-item {{ request()->is('tournaments*') ? 'active' : '' }}">
            <a href="/tournaments">Турниры </a>
        </span>
        <div style="position: relative; display: flex; align-items: center;">
            <span class="menu-item {{ request()->is('articles*') || request()->is('judges*') ? 'active' : '' }}" id="info-menu">
                <a href="#">Информация</a>
            </span>

            @php
                $infoMenuItems = [];

                // Добавляем статьи
                if(isset($featuredArticles) && $featuredArticles->count() > 0) {
                    $infoMenuItems = array_merge($infoMenuItems, $featuredArticles->map(function($article) {
                        return [
                            'label' => $article->title,
                            'link' => route('articles.show', $article->slug),
                            'icon' => 'article'
                        ];
                    })->toArray());
                }

                // Добавляем судей
                $infoMenuItems[] = [
                    'label' => __('clm.judges'),
                    'link' => '/judges',
                    'icon' => 'article'
                ];
            @endphp

            @if(count($infoMenuItems) > 0)
                <x-dropdown-menu
                    name="info-menu"
                    :menu-owner-id="'info-menu'"
                    :menu-items="$infoMenuItems"
                    selected="self"
                />
            @endif
        </div>
    </nav>

    @if (Route::has('login'))
        <nav class="action-buttons">
            @auth

                <div style="position: relative; display: inline-block;">
                    <a
{{--                        href="{{ url('/dashboard') }}"--}}
                            class=""
                            id="user-menu"
                    >
                        @include('users.avatar', ['user' => auth()->user(), 'class' => 'menu-avatar'])
                    </a>

                    <x-dropdown-menu
                        name="user-menu"
                        :menu-owner-id="'user-menu'"
                        :menu-items="$menuItems"
                        selected="self"
                    />
                </div>

            @else
                <span class="login">
                <a href="{{ route('login') }}" class="">
{{--                    {{ __('clm.loginBtn') }}--}}
                    <img src="/img/login.svg" alt="Login">
                </a>
                </span>
{{--                @if (!request()->is('login'))--}}
{{--                    <a href="{{ route('login') }}" class="btn btn-login">--}}
{{--                        {{ __('clm.loginBtn') }}--}}
{{--                    </a>--}}
{{--                @endif--}}

{{--                @if (Route::has('register'))--}}
{{--                    <a--}}
{{--                            href="{{ route('register') }}"--}}
{{--                            class="btn btn-register">--}}
{{--                        {{ __('clm.registerBtn') }}--}}
{{--                    </a>--}}
{{--                @endif--}}
            @endauth

            @include('layouts.langmenu')

        </nav>
    @endif
</header>
