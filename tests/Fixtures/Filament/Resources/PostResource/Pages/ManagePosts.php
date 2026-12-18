<?php

namespace Noquierouser\Compa\Tests\Fixtures\Filament\Resources\PostResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\PostResource;

class ManagePosts extends ManageRecords
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
