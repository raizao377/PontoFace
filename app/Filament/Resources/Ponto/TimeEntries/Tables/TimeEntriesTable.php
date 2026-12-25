<?php

namespace App\Filament\Resources\Ponto\TimeEntries\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TimeEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('recorded_at', 'desc')
            ->columns([
                TextColumn::make('recorded_at')
                    ->label('Registrado em')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Colaborador')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('terminal.name')
                    ->label('Terminal')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('device_id')
                    ->label('Dispositivo')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('match_score')
                    ->label('Score')
                    ->numeric(4)
                    ->sortable(),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
