@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/articles.css') }}">
@endpush

@section('content')
    <div class="content-main">
        <div class="category-header">
            <h1>
                @if($category->icon)
                    <span class="material-symbols-outlined">{{ $category->icon }}</span>
                @endif
                {{ $category->name }}
            </h1>
            @if($category->description)
                <p class="category-description">{{ $category->description }}</p>
            @endif
        </div>

        <section class="categories-filter">
            <h3>Другие категории</h3>
            <div class="categories-list">
                <a href="{{ route('articles.public.index') }}" class="category-link">Все</a>
                @foreach($categories as $cat)
                    <a href="{{ route('categories.show', $cat->slug) }}"
                       class="category-link {{ $cat->id === $category->id ? 'active' : '' }}">
                        @if($cat->icon)
                            <span class="material-symbols-outlined">{{ $cat->icon }}</span>
                        @endif
                        {{ $cat->name }} ({{ $cat->published_articles_count }})
                    </a>
                @endforeach
            </div>
        </section>

        <section class="category-articles">
            <h2>Статьи в категории "{{ $category->name }}"</h2>
            <div class="articles-grid">
                @forelse($articles as $article)
                    <div class="article-card">
                        @if($article->thumbnail)
                            <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="article-thumbnail">
                        @endif
                        <div class="article-content">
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
                    <p>В этой категории пока нет опубликованных статей</p>
                @endforelse
            </div>

            <div class="pagination">
                {{ $articles->links() }}
            </div>
        </section>
    </div>
@endsection
