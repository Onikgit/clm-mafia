@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/articles.css') }}">
@endpush

@section('content')
    <div class="content-main">
        <h1>Статьи</h1>

        @if($featuredArticles->count() > 0)
            <section class="featured-articles">
                <h2>Избранные статьи</h2>
                <div class="articles-grid featured">
                    @foreach($featuredArticles as $article)
                        <div class="article-card featured-card">
                            @if($article->thumbnail)
                                <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="article-thumbnail">
                            @endif
                            <div class="article-content">
                                <span class="article-category">{{ $article->category->name }}</span>
                                <h3>
                                    <a href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
                                </h3>
                                <p class="article-excerpt">{{ $article->excerpt_or_content }}</p>
                                <div class="article-meta">
                                    <span>{{ $article->user->name }}</span>
                                    <span>{{ $article->published_date }}</span>
                                    <span>{{ $article->views }} просмотров</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="categories-filter">
            <h3>Категории</h3>
            <div class="categories-list">
                <a href="{{ route('articles.public.index') }}" class="category-link">Все</a>
                @foreach($categories as $category)
                    <a href="{{ route('categories.show', $category->slug) }}" class="category-link">
                        @if($category->icon)
                            <span class="material-symbols-outlined">{{ $category->icon }}</span>
                        @endif
                        {{ $category->name }} ({{ $category->published_articles_count }})
                    </a>
                @endforeach
            </div>
        </section>

        <section class="all-articles">
            <h2>Все статьи</h2>
            <div class="articles-grid">
                @forelse($articles as $article)
                    <div class="article-card">
                        @if($article->thumbnail)
                            <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="article-thumbnail">
                        @endif
                        <div class="article-content">
                            <span class="article-category">{{ $article->category->name }}</span>
                            <h3>
                                <a href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
                            </h3>
                            <p class="article-excerpt">{{ $article->excerpt_or_content }}</p>
                            <div class="article-meta">
                                <span>{{ $article->user->name }}</span>
                                <span>{{ $article->published_date }}</span>
                                <span>{{ $article->views }} просмотров</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <p>Статьи не найдены</p>
                @endforelse
            </div>

            <div class="pagination">
                {{ $articles->links() }}
            </div>
        </section>
    </div>
@endsection
