<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleType extends Model
{
    protected $table = 'minoru_article_types';

    protected $fillable = [
        'name',
        'slug',
        'theming_file',
        'class_name',
    ];

    public function isDiscovered(): bool
    {
        return filled($this->class_name);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'article_type_id');
    }
}
