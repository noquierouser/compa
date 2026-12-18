<?php

namespace Noquierouser\Compa\Tests\Fixtures\Filament\Resources;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Noquierouser\Compa\Support\SearchText;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\PostResource\Pages\ManagePosts;
use Noquierouser\Compa\Tests\Fixtures\Models\Author;
use Noquierouser\Compa\Tests\Fixtures\Models\Post;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Posts';

    protected static ?int $navigationSort = 2;

    protected static ?int $globalSearchSort = 1;

    protected static int $globalSearchResultsLimit = 50;

    public static bool $searchable = true;

    public static string $groupLabel = 'posts';

    public static function getModelLabel(): string
    {
        return 'post';
    }

    public static function getPluralModelLabel(): string
    {
        return static::$groupLabel;
    }

    public static function canGloballySearch(): bool
    {
        return static::$searchable;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number'];
    }

    /**
     * Finds a post by its exact number or by its author's name or code, with the
     * exact number first, then the newest.
     */
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        /** @var Builder<Post> $query */
        $folded = SearchText::fold($search);
        $number = ctype_digit($folded) ? (int) $folded : null;

        $query
            ->where(function (Builder $query) use ($folded): void {
                $query
                    ->where('number', 'like', $folded.'%')
                    ->orWhereHas('author', fn (Builder $author): Builder => $author->matching($folded));
            })
            ->orderByRaw('(number = ?) desc', [$number ?? -1])
            ->orderByDesc('published_at');
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        /** @var Post $record */
        return 'Post '.$record->number.' · '.$record->author->name;
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return static::getUrl('index');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('number')->numeric()->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('number'),
            TextColumn::make('author.name'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePosts::route('/'),
        ];
    }
}
