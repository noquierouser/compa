<?php

namespace Noquierouser\Compa\Tests\Fixtures\Filament\Resources\AuthorResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\AuthorResource;

class ManageAuthors extends ManageRecords
{
    protected static string $resource = AuthorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
