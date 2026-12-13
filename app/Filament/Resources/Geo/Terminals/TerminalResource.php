<?php

namespace App\Filament\Resources\Geo\Terminals;

use App\Filament\Resources\Geo\Terminals\Pages\CreateTerminal;
use App\Filament\Resources\Geo\Terminals\Pages\EditTerminal;
use App\Filament\Resources\Geo\Terminals\Pages\ListTerminals;
use App\Filament\Resources\Geo\Terminals\Schemas\TerminalForm;
use App\Filament\Resources\Geo\Terminals\Tables\TerminalsTable;
use App\Models\Geo\Terminal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TerminalResource extends Resource
{
    protected static ?string $model = Terminal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $navigationLabel = 'Terminais';

    protected static ?string $modelLabel = 'Terminal';

    protected static ?string $pluralModelLabel = 'Terminais';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Cadastros';

    public static function form(Schema $schema): Schema
    {
        return TerminalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TerminalsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTerminals::route('/'),
            'create' => CreateTerminal::route('/create'),
            'edit' => EditTerminal::route('/{record}/edit'),
        ];
    }
}
