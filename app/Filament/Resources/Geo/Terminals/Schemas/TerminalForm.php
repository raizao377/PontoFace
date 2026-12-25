<?php

namespace App\Filament\Resources\Geo\Terminals\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TerminalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('empresa_id')
                    ->label('Empresa')
                    ->relationship('empresa', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live(),
                TextInput::make('name')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255),
                TextInput::make('latitude')
                    ->label('Latitude')
                    ->numeric()
                    ->required()
                    ->minValue(-90)
                    ->maxValue(90),
                TextInput::make('longitude')
                    ->label('Longitude')
                    ->numeric()
                    ->required()
                    ->minValue(-180)
                    ->maxValue(180),
                TextInput::make('radius_meters')
                    ->label('Raio (metros)')
                    ->numeric()
                    ->required()
                    ->minValue(1),
                TextInput::make('maximum_accuracy_meters')
                    ->label('Precisão máxima (metros)')
                    ->numeric()
                    ->minValue(0),
                Toggle::make('active')
                    ->label('Ativo')
                    ->default(true),
                Select::make('users')
                    ->label('Colaboradores')
                    ->relationship(
                        'users',
                        'name',
                        modifyQueryUsing: fn (Builder $query, Get $get): Builder => $query
                            ->where('empresa_id', $get('empresa_id') ?? 0),
                    )
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->disabled(fn (Get $get): bool => blank($get('empresa_id'))),
            ]);
    }
}
