<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class Article extends Model
{
    use HasFactory;

    const IMG_TYPES = [
        'thumbnail' => ['dir' => 'articles/thumbnails/', 'width' => 800, 'height' => 450],
        'content_image' => ['dir' => 'articles/content/', 'width' => 1200, 'height' => 800],
    ];

    /**
     * Атрибуты, которые можно массово присваивать.
     *
     * @var array<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'thumbnail',
        'status',
        'published_at',
        'views',
        'featured',
        'sort_order',
        'meta_title',
        'meta_description',
        'user_id',
        'category_id',
    ];

    /**
     * Атрибуты, которые должны быть преобразованы к типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'published_at' => 'datetime',
        'featured' => 'boolean',
        'views' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Загрузка модели.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($article) {
            if (empty($article->slug)) {
                $article->slug = Str::slug($article->title);
            }
        });

        static::updating(function ($article) {
            if ($article->isDirty('title') && empty($article->slug)) {
                $article->slug = Str::slug($article->title);
            }
        });

        static::deleting(function ($article) {
            // Удаление обложки при удалении статьи
            if ($article->thumbnail) {
                Storage::disk('public')->delete($article->thumbnail);
            }
        });
    }

    /**
     * Сохранение изображения для статьи.
     *
     * @param \Illuminate\Http\Request $request
     * @param string $type
     * @param Article|null $article
     * @return string
     */
    public static function saveImg($request, $type, $article = null)
    {
        // Генерация случайного имени файла с расширением .png
        $filename = Str::random(8) . '.png';

        $imgType = self::IMG_TYPES[$type];

        $manager = new ImageManager(new Driver());
        $image = $manager->read($request->file($type))
            ->resize($imgType['width'], $imgType['height'])
            ->toPng();

        // Сохранение в хранилище с полным путём
        Storage::disk('public')->put("/{$imgType['dir']}{$filename}", $image);

        if ($article && $article->thumbnail) {
            Storage::disk('public')->delete($article->thumbnail);
        }

        return "{$imgType['dir']}{$filename}";
    }

    /**
     * Получить пользователя, владеющего статьёй.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Получить категорию, к которой принадлежит статья.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Ограничить запрос только опубликованными статьями.
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Ограничить запрос только избранными статьями.
     */
    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    /**
     * Увеличить счётчик просмотров.
     */
    public function incrementViews()
    {
        $this->increment('views');
    }

    /**
     * Получить отформатированную дату публикации.
     */
    public function getPublishedDateAttribute()
    {
        return $this->published_at ? $this->published_at->format('d.m.Y') : null;
    }

    /**
     * Получить краткое описание или сгенерировать из содержимого.
     */
    public function getExcerptOrContentAttribute()
    {
        return $this->excerpt ?: Str::limit(strip_tags($this->content), 200);
    }

    /**
     * Проверить, опубликована ли статья.
     */
    public function isPublished()
    {
        return $this->status === 'published'
            && $this->published_at
            && $this->published_at <= now();
    }
}
