<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Minoru\Laravel\Models\Concerns\GeneratesSlug;

class ArticleTag extends Model
{
    use GeneratesSlug;

    protected $table = 'minoru_article_tags';

    protected $fillable = [
        'name',
        'slug',
    ];

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'minoru_article_article_tag', 'article_tag_id', 'article_id');
    }
}
