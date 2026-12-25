<?php

namespace App\Filament\Resources\Ponto\TimeEntries;

use App\Filament\Resources\Ponto\TimeEntries\Pages\ListTimeEntries;
use App\Filament\Resources\Ponto\TimeEntries\Tables\TimeEntriesTable;
use App\Models\Ponto\TimeEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TimeEntryResource extends Resource
{
    protected static ?string $model = TimeEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Registros de Ponto';

    protected static ?string $modelLabel = 'Registro de Ponto';

    protected static ?string $pluralModelLabel = 'Registros de Ponto';

    protected static string|\UnitEnum|null $navigationGroup = 'Ponto';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return TimeEntriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTimeEntries::route('/'),
        ];
    }
}
