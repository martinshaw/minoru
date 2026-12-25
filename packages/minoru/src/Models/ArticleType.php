<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Minoru\Laravel\Models\Concerns\GeneratesSlug;

class ArticleType extends Model
{
    use GeneratesSlug;

    protected $table = 'minoru_article_types';

    protected $fillable = [
        'name',
        'slug',
        'theming_file',
    ];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'article_type_id');
    }
}
