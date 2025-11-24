@extends('layouts.dashboard')

@section('content')
    <div class="clm-border gap-1">
        @include('widgets.list-title', [
            'title' => 'Статьи',
            'resource' => 'manage.articles'
        ])

        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        @foreach ($cols as $col)
                            <th class="{{ $col->class }}">{{ $col->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($articles as $article)
                        <tr>
                            <td class="w-30">{{ $article->title }}</td>
                            <td class="w-15">{{ $article->category->name }}</td>
                            <td class="w-15">{{ $article->user->name }}</td>
                            <td class="w-10">
                                @if ($article->status === 'published')
                                    <span style="color: green;">Опубликована</span>
                                @else
                                    <span style="color: gray;">Черновик</span>
                                @endif
                            </td>
                            <td class="w-10">{{ $article->views }}</td>
                            <td class="w-15">
                                {{ $article->published_at ? $article->published_at->format('d.m.Y H:i') : '-' }}
                            </td>
                            <td class="w-20">
                                <a href="{{ route('manage.articles.edit', $article) }}" class="btn-icon btn-icon-primary" title="Редактировать">
                                    <span class="material-symbols-outlined">edit</span>
                                </a>
                                @if($article->isPublished())
                                    <a href="{{ route('articles.show', $article->slug) }}" target="_blank" class="btn-icon btn-icon-info" title="Просмотр">
                                        <span class="material-symbols-outlined">visibility</span>
                                    </a>
                                @endif
                                <form action="{{ route('manage.articles.destroy', $article) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-icon btn-icon-danger" onclick="return confirm('Удалить статью?')" title="Удалить">
                                        <span class="material-symbols-outlined">delete</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center;">Статьи не найдены</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-container">
            {{ $articles->links() }}
        </div>
    </div>

    <style>
        /* Базовые стили для кнопок-иконок */
        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            padding: 0;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
            margin-right: 4px;
            text-decoration: none;
        }
        /* Размер иконки внутри кнопки */
        .btn-icon .material-symbols-outlined {
            font-size: 18px;
        }
        /* Синяя кнопка (редактирование) */
        .btn-icon-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-icon-primary:hover {
            background-color: #0056b3;
        }
        /* Голубая кнопка (просмотр) */
        .btn-icon-info {
            background-color: #17a2b8;
            color: white;
        }
        .btn-icon-info:hover {
            background-color: #117a8b;
        }
        /* Красная кнопка (удаление) */
        .btn-icon-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-icon-danger:hover {
            background-color: #c82333;
        }
        .custom-table th{
            text-align: left;
            font-size: 20px;
        }
    </style>
@endsection
