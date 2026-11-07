<?php

namespace App\Filament\Resources\Shipments\Tables;

use App\Filament\Filters\DateRangeFilter;
use App\Models\Shipment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShipmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.number')
                    ->label('Order')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('courier')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tracking_number')
                    ->searchable(),
                TextColumn::make('shipped_at')
                    ->dateTime()
                    ->placeholder('Not shipped yet')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('order')
                    ->relationship('order', 'number')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('courier')
                    ->options(array_combine(Shipment::COURIERS, Shipment::COURIERS)),
                TernaryFilter::make('shipped')
                    ->label('Shipped')
                    ->placeholder('All shipments')
                    ->trueLabel('Shipped')
                    ->falseLabel('Not shipped yet')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('shipped_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('shipped_at'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                DateRangeFilter::make('shipped_at', 'Shipped'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
