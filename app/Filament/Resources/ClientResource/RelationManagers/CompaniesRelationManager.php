<?php

namespace App\Filament\Resources\ClientResource\RelationManagers;

use App\Company;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Negocios (cartas) del cliente, con publicar/despublicar como en /admin/platform. */
class CompaniesRelationManager extends RelationManager
{
    protected static string $relationship = 'companies';

    protected static ?string $title = 'Negocios';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Negocio')->searchable(),
                TextColumn::make('slug')->label('URL')
                    ->formatStateUsing(fn (Company $record): string => $record->publicPath())
                    ->url(fn (Company $record): string => $record->publicUrl(), shouldOpenInNewTab: true),
                TextColumn::make('template')->label('Plantilla')->placeholder('—'),
                ToggleColumn::make('enabled')->label('Publicada'),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y'),
            ]);
    }
}
