<?php

namespace Noquierouser\Compa\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Noquierouser\Compa\Support\SearchText;
use Noquierouser\Compa\Tests\Fixtures\Database\Factories\AuthorFactory;

/**
 * Keeps a folded `search_text` column, as a project that searches without
 * regard for case or accents would do.
 */
class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (Author $author): void {
            $author->search_text = SearchText::fold(trim($author->name.' '.(string) $author->code));
        });
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Matches every folded word against the precomputed column.
     *
     * @param  Builder<Author>  $query
     */
    public function scopeMatching(Builder $query, string $search): void
    {
        foreach (array_filter(explode(' ', SearchText::fold($search))) as $word) {
            $query->where('search_text', 'like', '%'.$word.'%');
        }
    }

    protected static function newFactory(): AuthorFactory
    {
        return AuthorFactory::new();
    }
}
