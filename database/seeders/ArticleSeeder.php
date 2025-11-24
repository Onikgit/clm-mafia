<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;

class ArticleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first user as author (or create one if none exists)
        $user = User::first();
        if (!$user) {
            echo "Warning: No users found. Please create a user first.\n";
            return;
        }

        // Get all categories
        $categories = Category::all();
        if ($categories->isEmpty()) {
            echo "Warning: No categories found. Please run CategorySeeder first.\n";
            return;
        }

        $articles = [
            [
                'title' => 'Добро пожаловать в CLM',
                'slug' => 'welcome-to-clm',
                'excerpt' => 'Представляем вашему вниманию новую платформу для организации турниров по мафии',
                'content' => '<h2>Добро пожаловать</h2><p>CLM (Club League Manager) - это современная платформа для организации и проведения турниров по мафии. Здесь вы найдете все необходимые инструменты для управления клубами, турнирами и играми.</p><p>Мы рады приветствовать вас в нашем сообществе!</p>',
                'status' => 'published',
                'published_at' => now()->subDays(10),
                'featured' => true,
                'category_id' => $categories->where('slug', 'info')->first()->id ?? $categories->first()->id,
            ]
        ];

        foreach ($articles as $articleData) {
            Article::create(array_merge($articleData, [
                'user_id' => $user->id,
                'views' => rand(10, 500),
            ]));
        }

        echo "Articles seeded successfully!\n";
    }
}
