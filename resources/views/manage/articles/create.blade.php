@extends('layouts.dashboard')

@section('content')
    <div class="clm-border gap-1">
        <h2>Создать статью</h2>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('manage.articles.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label for="title">Заголовок *</label>
                <input type="text" name="title" id="title" class="form-control" value="{{ old('title') }}" required>
            </div>

            <div class="form-group">
                <label for="slug">Slug (оставьте пустым для автогенерации)</label>
                <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug') }}">
            </div>

            <div class="form-group">
                <label for="category_id">Категория *</label>
                <select name="category_id" id="category_id" class="form-control" required>
                    <option value="">Выберите категорию</option>
                    @foreach($categories as $id => $name)
                        <option value="{{ $id }}" {{ old('category_id') == $id ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="excerpt">Краткое описание</label>
                <textarea name="excerpt" id="excerpt" class="form-control" rows="3">{{ old('excerpt') }}</textarea>
            </div>

            <div class="form-group">
                <label for="content">Содержание *</label>
                <div style="margin-bottom: 10px;">
                    <button type="button" id="toggle-html-mode" class="btn btn-sm btn-secondary">
                        <span class="material-symbols-outlined" style="font-size: 16px; vertical-align: middle;">code</span>
                        HTML режим
                    </button>
                    <input type="hidden" id="is-html-mode" name="is_html_mode" value="0">
                </div>
                <div id="visual-editor-container">
                    <input id="article_content" type="hidden" name="content" value="{{ old('content') }}">
                    <trix-editor input="article_content" id="trix-editor" style="max-height: 1000px; overflow-y: auto;"></trix-editor>
                </div>
                <div id="html-editor-container" style="display: none;">
                    <textarea id="html-editor" name="content_raw" class="form-control" style="font-family: monospace; font-size: 13px; max-height: 1000px; overflow-y: auto; height: 800px;">{{ old('content') }}</textarea>
                </div>
            </div>

            <div class="form-group">
                <label for="thumbnail">Обложка (изображение)</label>
                <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*">
            </div>

            <div class="form-group">
                <label for="status">Статус *</label>
                <select name="status" id="status" class="form-control" required>
                    <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Черновик</option>
                    <option value="published" {{ old('status') == 'published' ? 'selected' : '' }}>Опубликована</option>
                </select>
            </div>

            <div class="form-group">
                <label for="published_at">Дата публикации</label>
                <input type="datetime-local" name="published_at" id="published_at" class="form-control" value="{{ old('published_at') }}">
            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" name="featured" value="1" {{ old('featured') ? 'checked' : '' }}>
                    Избранная статья
                </label>
            </div>

            <div class="form-group">
                <label for="sort_order">Порядок сортировки</label>
                <input type="number" name="sort_order" id="sort_order" class="form-control" value="{{ old('sort_order', 0) }}" min="0">
                <small class="form-text">Чем меньше число, тем выше в списке. По умолчанию: 0</small>
            </div>

            <div class="form-group">
                <label for="meta_title">SEO: Meta Title</label>
                <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title') }}">
            </div>

            <div class="form-group">
                <label for="meta_description">SEO: Meta Description</label>
                <textarea name="meta_description" id="meta_description" class="form-control" rows="2">{{ old('meta_description') }}</textarea>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">Создать статью</button>
                <a href="{{ route('manage.articles.index') }}" class="btn btn-secondary">Отмена</a>
            </div>
        </form>
    </div>

    @include('manage.articles.trix-editor-script')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Кнопка переключения HTML режима
            const toggleBtn = document.getElementById('toggle-html-mode');
            const visualContainer = document.getElementById('visual-editor-container');
            const htmlContainer = document.getElementById('html-editor-container');
            const trixEditor = document.getElementById('trix-editor');
            const htmlEditor = document.getElementById('html-editor');
            const hiddenInput = document.getElementById('article_content');
            const isHtmlModeInput = document.getElementById('is-html-mode');
            let isHtmlMode = false;

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    isHtmlMode = !isHtmlMode;

                    if (isHtmlMode) {
                        // Переключение в HTML режим
                        htmlEditor.value = hiddenInput.value;
                        visualContainer.style.display = 'none';
                        htmlContainer.style.display = 'block';
                        isHtmlModeInput.value = '1';
                        toggleBtn.innerHTML = '<span class="material-symbols-outlined" style="font-size: 16px; vertical-align: middle;">visibility</span> Визуальный режим';
                    } else {
                        // Переключение в визуальный режим
                        if (confirm('Внимание! При переключении в визуальный режим некоторые HTML теги могут быть изменены или удалены. Продолжить?')) {
                            hiddenInput.value = htmlEditor.value;
                            trixEditor.editor.loadHTML(htmlEditor.value);
                            htmlContainer.style.display = 'none';
                            visualContainer.style.display = 'block';
                            isHtmlModeInput.value = '0';
                            toggleBtn.innerHTML = '<span class="material-symbols-outlined" style="font-size: 16px; vertical-align: middle;">code</span> HTML режим';
                            isHtmlMode = false;
                        } else {
                            isHtmlMode = true; // Остаемся в HTML режиме
                        }
                    }
                });

                // При отправке формы правильно управляем полями
                document.querySelector('form').addEventListener('submit', function(e) {
                    if (isHtmlMode) {
                        // В HTML режиме: копируем из textarea в hidden input и отключаем textarea
                        hiddenInput.value = htmlEditor.value;
                        htmlEditor.disabled = true;
                    } else {
                        // В визуальном режиме: отключаем textarea
                        htmlEditor.disabled = true;
                    }
                });
            }
        });
    </script>
@endsection
