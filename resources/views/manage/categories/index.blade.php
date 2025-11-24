@extends('layouts.dashboard')

@section('content')
    <div class="clm-border gap-1">
        @include('widgets.list-title', [
            'title' => 'Категории статей',
            'resource' => 'categories'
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
                    @forelse ($categories as $category)
                        <tr>
                            <td class="w-20">{{ $category->name }}</td>
                            <td class="w-20">{{ $category->slug }}</td>
                            <td class="w-40">{{ Str::limit($category->description, 100) }}</td>
                            <td class="w-10">{{ $category->articles_count }}</td>
                            <td class="w-10">
                                <a href="{{ route('categories.edit', $category) }}" class="btn-icon btn-icon-primary" title="Редактировать">
                                    <span class="material-symbols-outlined">edit</span>
                                </a>
                                @if($category->articles_count == 0)
                                    <form action="{{ route('categories.destroy', $category) }}" method="POST" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon btn-icon-danger" onclick="return confirm('Удалить категорию?')" title="Удалить">
                                            <span class="material-symbols-outlined">delete</span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center;">Категории не найдены</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-container">
            {{ $categories->links() }}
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
        /* Красная кнопка (удаление) */
        .btn-icon-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-icon-danger:hover {
            background-color: #c82333;
        }
    </style>
@endsection
