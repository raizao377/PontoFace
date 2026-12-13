<?php

namespace App\Filament\Resources\Geo\Terminals\Pages;

use App\Filament\Resources\Geo\Terminals\TerminalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTerminals extends ListRecords
{
    protected static string $resource = TerminalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
