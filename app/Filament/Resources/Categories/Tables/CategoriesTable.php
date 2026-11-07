<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Filament\Filters\DateRangeFilter;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->state(fn (Category $record) => $record->updated_at?->isSameDay($record->created_at) ? null : $record->updated_at)
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('has_products')
                    ->label('Has products')
                    ->placeholder('All categories')
                    ->trueLabel('With products')
                    ->falseLabel('Without products')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('products'),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('products'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                DateRangeFilter::make('created_at', 'Created'),
                DateRangeFilter::make('updated_at', 'Updated'),
            ])
            ->actionsColumnLabel('Actions')
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()
                        ->before(function (DeleteAction $action, Category $record): void {
                            if ($record->products()->exists()) {
                                self::notifyCategoriesHaveProducts($action);
                            }
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, Collection $records): void {
                            if ($records->toQuery()->whereHas('products')->exists()) {
                                self::notifyCategoriesHaveProducts($action);
                            }
                        }),
                ]),
            ]);
    }

    protected static function notifyCategoriesHaveProducts(Action $action): void
    {
        Notification::make()
            ->danger()
            ->title('Cannot delete categories that still have products')
            ->body('Move or delete their products first.')
            ->send();

        $action->halt();
    }
}
