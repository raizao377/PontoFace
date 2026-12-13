<?php

namespace App\Filament\Resources\Geo\Terminals\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TerminalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('latitude')
                    ->label('Latitude')
                    ->sortable(),
                TextColumn::make('longitude')
                    ->label('Longitude')
                    ->sortable(),
                TextColumn::make('radius_meters')
                    ->label('Raio (m)')
                    ->sortable(),
                TextColumn::make('maximum_accuracy_meters')
                    ->label('Precisão máx. (m)')
                    ->placeholder('—'),
                IconColumn::make('active')
                    ->label('Ativo')
                    ->boolean(),
                TextColumn::make('users_count')
                    ->label('Colaboradores')
                    ->counts('users'),
                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
