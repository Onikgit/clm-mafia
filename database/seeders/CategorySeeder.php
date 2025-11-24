<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Инфо',
                'slug' => 'info',
                'description' => 'Инфо статьи',
                'icon' => 'newspaper',
            ],
            [
                'name' => 'Vip',
                'slug' => 'vip',
                'description' => 'Вип доступ на материалы',
                'icon' => 'school',
            ]
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
