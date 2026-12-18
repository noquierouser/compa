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
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\AuthorResource\Pages\ManageAuthors;
use Noquierouser\Compa\Tests\Fixtures\Models\Author;

class AuthorResource extends Resource
{
    protected static ?string $model = Author::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Authors';

    protected static ?int $navigationSort = 1;

    protected static ?int $globalSearchSort = 0;

    protected static int $globalSearchResultsLimit = 50;

    /**
     * Lets a test turn global search off to prove the palette honors it.
     */
    public static bool $searchable = true;

    public static function getModelLabel(): string
    {
        return 'author';
    }

    public static function getPluralModelLabel(): string
    {
        return 'authors';
    }

    public static function canGloballySearch(): bool
    {
        return static::$searchable;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['search_text'];
    }

    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        /** @var Builder<Author> $query */
        $query->matching($search)->orderBy('search_text');
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        /** @var Author $record */
        return $record->name;
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return static::getUrl('index');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('code'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name'),
            TextColumn::make('code'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAuthors::route('/'),
        ];
    }
}
