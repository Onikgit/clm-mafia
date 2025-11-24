@extends('layouts.dashboard')

@section('content')
    <div class="clm-border gap-1">
        <h2>Создать категорию</h2>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('categories.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="name">Название *</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
            </div>

            <div class="form-group">
                <label for="slug">Slug (оставьте пустым для автогенерации)</label>
                <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug') }}">
            </div>

            <div class="form-group">
                <label for="description">Описание</label>
                <textarea name="description" id="description" class="form-control" rows="3">{{ old('description') }}</textarea>
            </div>

            <div class="form-group">
                <label for="icon">Иконка (Material Icons название)</label>
                <input type="text" name="icon" id="icon" class="form-control" value="{{ old('icon') }}" placeholder="article">
                <small>Например: article, newspaper, description</small>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">Создать категорию</button>
                <a href="{{ route('categories.index') }}" class="btn btn-secondary">Отмена</a>
            </div>
        </form>
    </div>

    <style>
        h2 {
            color: #e0e0e0;
            margin-bottom: 1.5rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #e0e0e0;
        }
        .form-control, input[type="text"], textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #3a3a3a;
            border-radius: 4px;
            background-color: #1a1a1a !important;
            color: #e0e0e0 !important;
        }
        .form-control:focus, input:focus, textarea:focus {
            outline: none;
            border-color: #007bff;
        }
        small {
            color: #999;
            font-size: 0.875rem;
        }
        .btn {
            padding: 0.5rem 1rem;
            margin-right: 0.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-secondary {
            background-color: #3a3a3a;
            color: #e0e0e0;
            border: 1px solid #4a4a4a;
        }
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        .alert-danger {
            background-color: #5a1a1a;
            color: #ffaaaa;
            border: 1px solid #8a2a2a;
        }
    </style>
@endsection
