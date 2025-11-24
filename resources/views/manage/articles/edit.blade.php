@extends('layouts.dashboard')

@section('content')
    <div class="clm-border gap-1">
        <h2>Редактировать статью</h2>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('manage.articles.update', $article) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="title">Заголовок *</label>
                <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $article->title) }}" required>
            </div>

            <div class="form-group">
                <label for="slug">Slug</label>
                <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $article->slug) }}">
            </div>

            <div class="form-group">
                <label for="category_id">Категория *</label>
                <select name="category_id" id="category_id" class="form-control" required>
                    <option value="">Выберите категорию</option>
                    @foreach($categories as $id => $name)
                        <option value="{{ $id }}" {{ old('category_id', $article->category_id) == $id ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="excerpt">Краткое описание</label>
                <textarea name="excerpt" id="excerpt" class="form-control" rows="3">{{ old('excerpt', $article->excerpt) }}</textarea>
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
                    <input id="article_content" type="hidden" name="content" value="{{ old('content', $article->content) }}">
                    <trix-editor input="article_content" id="trix-editor" style="max-height: 1000px; overflow-y: auto;"></trix-editor>
                </div>
                <div id="html-editor-container" style="display: none;">
                    <textarea id="html-editor" name="content_raw" class="form-control" style="font-family: monospace; font-size: 13px; max-height: 1000px; overflow-y: auto; height: 800px;">{{ old('content', $article->content) }}</textarea>
                </div>
            </div>

            <div class="form-group">
                <label for="thumbnail">Обложка (изображение)</label>
                @if($article->thumbnail)
                    <div id="current-thumbnail">
                        <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="Current thumbnail" style="max-width: 200px; margin-bottom: 10px; display: block;">
                        <p>Текущая обложка</p>
                        <button type="button" id="clear-thumbnail" class="btn btn-sm btn-danger" style="margin-bottom: 10px;">
                            <span class="material-symbols-outlined" style="font-size: 16px; vertical-align: middle;">delete</span>
                            Очистить изображение
                        </button>
                    </div>
                @endif
                <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*">
                <input type="hidden" name="remove_thumbnail" id="remove_thumbnail" value="0">
            </div>

            <div class="form-group">
                <label for="status">Статус *</label>
                <select name="status" id="status" class="form-control" required>
                    <option value="draft" {{ old('status', $article->status) == 'draft' ? 'selected' : '' }}>Черновик</option>
                    <option value="published" {{ old('status', $article->status) == 'published' ? 'selected' : '' }}>Опубликована</option>
                </select>
            </div>

            <div class="form-group">
                <label for="published_at">Дата публикации</label>
                <input type="datetime-local" name="published_at" id="published_at" class="form-control"
                    value="{{ old('published_at', $article->published_at ? $article->published_at->format('Y-m-d\TH:i') : '') }}">
            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" name="featured" value="1" {{ old('featured', $article->featured) ? 'checked' : '' }}>
                    Избранная статья
                </label>
            </div>

            <div class="form-group">
                <label for="sort_order">Порядок сортировки</label>
                <input type="number" name="sort_order" id="sort_order" class="form-control" value="{{ old('sort_order', $article->sort_order ?? 0) }}" min="0">
                <small class="form-text">Чем меньше число, тем выше в списке. По умолчанию: 0</small>
            </div>

            <div class="form-group">
                <label for="meta_title">SEO: Meta Title</label>
                <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $article->meta_title) }}">
            </div>

            <div class="form-group">
                <label for="meta_description">SEO: Meta Description</label>
                <textarea name="meta_description" id="meta_description" class="form-control" rows="2">{{ old('meta_description', $article->meta_description) }}</textarea>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">Обновить статью</button>
                <a href="{{ route('manage.articles.index') }}" class="btn btn-secondary">Отмена</a>
                @if($article->isPublished())
                    <a href="{{ route('articles.show', $article->slug) }}" target="_blank" class="btn btn-info">Просмотреть на сайте</a>
                @endif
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

            // Кнопка очистки изображения
            const clearBtn = document.getElementById('clear-thumbnail');
            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    if (confirm('Вы уверены, что хотите удалить текущую обложку?')) {
                        document.getElementById('current-thumbnail').style.display = 'none';
                        document.getElementById('remove_thumbnail').value = '1';
                        document.getElementById('thumbnail').value = '';
                    }
                });
            }
        });
    </script>
@endsection
