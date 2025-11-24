<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Role;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class ArticleController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->authorize('super_admin', new Role());
            return $next($request);
        });
    }

    /**
     * Отображение списка статей в админке.
     */
    public function index()
    {
        $cols = collect([
            [
                'name' => 'Заголовок',
                'class' => 'w-30',
                'prop' => 'title'
            ],
            [
                'name' => 'Категория',
                'class' => 'w-15',
                'prop' => 'category'
            ],
            [
                'name' => 'Автор',
                'class' => 'w-15',
                'prop' => 'author'
            ],
            [
                'name' => 'Статус',
                'class' => 'w-10',
                'prop' => 'status'
            ],
            [
                'name' => 'Просмотры',
                'class' => 'w-10',
                'prop' => 'views'
            ],
            [
                'name' => 'Дата публикации',
                'class' => 'w-15',
                'prop' => 'published_at'
            ],
            [
                'name' => 'Действия',
                'class' => 'w-20',
                'prop' => 'actions'
            ],
        ])->map(fn($item) => (object)$item);

        $sidebarMenu = SuperAdminController::getSidebarMenu('articles');

        $articles = Article::with(['category', 'user'])
            ->latest()
            ->paginate(20);

        return view('manage.articles.index', [
            'cols' => $cols,
            'sidebarMenu' => $sidebarMenu,
            'articles' => $articles
        ]);
    }

    /**
     * Отображение формы создания новой статьи.
     */
    public function create()
    {
        $sidebarMenu = SuperAdminController::getSidebarMenu('articles');
        $categories = Category::all()->pluck('name', 'id');

        return view('manage.articles.create', [
            'sidebarMenu' => $sidebarMenu,
            'categories' => $categories
        ]);
    }

    /**
     * Сохранение новой статьи в базе данных.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:articles,slug',
            'excerpt' => 'nullable|string',
            'content' => 'required|string',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'featured' => 'boolean',
            'sort_order' => 'nullable|integer',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['featured'] = $request->has('featured');

        // Обработка загрузки обложки
        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = Article::saveImg($request, 'thumbnail');
        }

        // Установка даты публикации если статус - опубликована и дата не указана
        if ($validated['status'] === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $article = Article::create($validated);

        // Очистка кэша статьи
        Cache::forget("article.{$article->slug}");

        return redirect()->route('manage.articles.index')->with('success', 'Статья успешно создана!');
    }

    /**
     * Отображение формы редактирования статьи.
     */
    public function edit(Article $article)
    {
        $sidebarMenu = SuperAdminController::getSidebarMenu('articles');
        $categories = Category::all()->pluck('name', 'id');

        return view('manage.articles.edit', [
            'sidebarMenu' => $sidebarMenu,
            'article' => $article,
            'categories' => $categories
        ]);
    }

    /**
     * Обновление статьи в базе данных.
     */
    public function update(Request $request, Article $article)
    {
        // Сохраняем старый slug для очистки кэша
        $oldSlug = $article->slug;

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:articles,slug,' . $article->id,
            'excerpt' => 'nullable|string',
            'content' => 'required|string',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'featured' => 'boolean',
            'sort_order' => 'nullable|integer',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
        ]);

        $validated['featured'] = $request->has('featured');

        // Обработка удаления обложки
        if ($request->input('remove_thumbnail') == '1' && $article->thumbnail) {
            Storage::disk('public')->delete($article->thumbnail);
            $validated['thumbnail'] = null;
        }

        // Обработка загрузки новой обложки
        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = Article::saveImg($request, 'thumbnail', $article);
        }

        // Установка даты публикации для новой публикации
        if ($validated['status'] === 'published' && empty($validated['published_at']) && $article->status !== 'published') {
            $validated['published_at'] = now();
        }

        $article->update($validated);

        // Очистка кэша статьи (для старого slug)
        Cache::forget("article.{$oldSlug}");

        // Очистка кэша для нового slug (если изменился)
        if ($article->slug !== $oldSlug) {
            Cache::forget("article.{$article->slug}");
        }

        return redirect()->route('manage.articles.index')->with('success', 'Статья успешно обновлена!');
    }

    /**
     * Удаление статьи из базы данных.
     */
    public function destroy(Article $article)
    {
        $slug = $article->slug;
        $article->delete();

        // Очистка кэша статьи
        Cache::forget("article.{$slug}");

        return redirect()->route('manage.articles.index')->with('success', 'Статья успешно удалена!');
    }

    /**
     * Загрузка изображений из Trix редактора.
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048'
        ]);

        $path = Article::saveImg($request, 'content_image');

        return response()->json([
            'url' => asset('storage/' . $path)
        ]);
    }
}
