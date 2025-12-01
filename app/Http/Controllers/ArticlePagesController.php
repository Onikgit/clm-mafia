<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ArticlePagesController extends Controller
{
    /**
     * Отображение списка опубликованных статей.
     */
    public function index()
    {
        $featuredArticles = Article::published()
            ->featured()
            ->with(['category', 'user'])
            ->limit(3)
            ->get();

        $articles = Article::published()
            ->with(['category', 'user'])
            ->orderBy('published_at', 'desc')
            ->paginate(12);

        $categories = Category::withCount('publishedArticles')
            ->having('published_articles_count', '>', 0)
            ->get();

        return view('articles.index', [
            'featuredArticles' => $featuredArticles,
            'articles' => $articles,
            'categories' => $categories
        ]);
    }

    /**
     * Отображение указанной статьи.
     */
    public function show(Article $article)
    {
        // Проверка опубликована ли статья
        if (!$article->isPublished()) {
            abort(404);
        }

        // Кэширование статьи (TTL из .env)
        $article = Cache::remember("article.{$article->slug}", config('cache.ttl'), function () use ($article) {
            return Article::with(['category', 'user'])
                ->where('id', $article->id)
                ->first();
        });

        // Увеличение счётчика просмотров
        $article->incrementViews();

        return view('articles.show', [
            'article' => $article
        ]);
    }

    /**
     * Отображение статей из определённой категории.
     */
    public function category(Category $category)
    {
        $articles = Article::published()
            ->where('category_id', $category->id)
            ->with(['user'])
            ->orderBy('published_at', 'desc')
            ->paginate(12);

        $categories = Category::withCount('publishedArticles')
            ->having('published_articles_count', '>', 0)
            ->get();

        return view('articles.category', [
            'category' => $category,
            'articles' => $articles,
            'categories' => $categories
        ]);
    }
}
