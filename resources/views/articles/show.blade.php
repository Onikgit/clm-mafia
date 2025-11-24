@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/articles.css') }}">
@endpush

@section('content')
    <div class="content-main">
        <article class="article-detail">
            <header class="article-header">
                <h1>{{ $article->title }}</h1>
            </header>

            <div class="article-body">
                {!! $article->content !!}
            </div>

        </article>
    </div>
@endsection
