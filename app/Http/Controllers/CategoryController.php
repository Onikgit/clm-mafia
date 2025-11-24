<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Role;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Http\Request;

class CategoryController extends Controller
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
     * Отображение списка категорий в админке.
     */
    public function index()
    {
        $cols = collect([
            [
                'name' => 'Название',
                'class' => 'w-20',
                'prop' => 'name'
            ],
            [
                'name' => 'Slug',
                'class' => 'w-20',
                'prop' => 'slug'
            ],
            [
                'name' => 'Описание',
                'class' => 'w-40',
                'prop' => 'description'
            ],
            [
                'name' => 'Кол-во статей',
                'class' => 'w-10',
                'prop' => 'articles_count'
            ],
            [
                'name' => 'Действия',
                'class' => 'w-10',
                'prop' => 'actions'
            ],
        ])->map(fn($item) => (object)$item);

        $sidebarMenu = SuperAdminController::getSidebarMenu('articles');

        $categories = Category::withCount('articles')
            ->latest()
            ->paginate(10);

        return view('manage.categories.index', [
            'cols' => $cols,
            'sidebarMenu' => $sidebarMenu,
            'categories' => $categories
        ]);
    }

    /**
     * Отображение формы создания новой категории.
     */
    public function create()
    {
        $sidebarMenu = SuperAdminController::getSidebarMenu('articles');

        return view('manage.categories.create', [
            'sidebarMenu' => $sidebarMenu
        ]);
    }

    /**
     * Сохранение новой категории в базе данных.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:categories,slug',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:100',
        ]);

        Category::create($validated);

        return redirect()->route('manage.articles.index')->with('success', 'Категория успешно создана!');
    }

    /**
     * Отображение формы редактирования категории.
     */
    public function edit(Category $category)
    {
        $sidebarMenu = SuperAdminController::getSidebarMenu('articles');

        return view('manage.categories.edit', [
            'sidebarMenu' => $sidebarMenu,
            'category' => $category
        ]);
    }

    /**
     * Обновление категории в базе данных.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:categories,slug,' . $category->id,
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:100',
        ]);

        $category->update($validated);

        return redirect()->route('manage.articles.index')->with('success', 'Категория успешно обновлена!');
    }

    /**
     * Удаление категории из базы данных.
     */
    public function destroy(Category $category)
    {
        // Проверка наличия статей в категории
        if ($category->articles()->count() > 0) {
            return redirect()->route('manage.articles.index')
                ->with('error', 'Невозможно удалить категорию, в которой есть статьи!');
        }

        $category->delete();

        return redirect()->route('manage.articles.index')->with('success', 'Категория успешно удалена!');
    }
}
