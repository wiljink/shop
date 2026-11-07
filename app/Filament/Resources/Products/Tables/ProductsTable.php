<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ProductsTable
{
    protected static function dateRangeFilter(string $column, string $label): Filter
    {
        return Filter::make($column)
            ->schema([
                DatePicker::make($column.'_from')->label($label.' from'),
                DatePicker::make($column.'_until')->label($label.' until'),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data[$column.'_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate($column, '>=', $date))
                ->when($data[$column.'_until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate($column, '<=', $date)))
            ->indicateUsing(function (array $data) use ($column, $label): array {
                $indicators = [];

                if ($data[$column.'_from'] ?? null) {
                    $indicators[] = $label.' from '.Carbon::parse($data[$column.'_from'])->toFormattedDateString();
                }

                if ($data[$column.'_until'] ?? null) {
                    $indicators[] = $label.' until '.Carbon::parse($data[$column.'_until'])->toFormattedDateString();
                }

                return $indicators;
            });
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price')
                    ->formatStateUsing(fn ($state): string => '₱'.number_format($state, 2))
                    ->sortable(),
                TextColumn::make('stock')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('stock_status')
                    ->label('Stock')
                    ->options([
                        'in_stock' => 'In stock',
                        'low_stock' => 'Low stock (10 or fewer)',
                        'out_of_stock' => 'Out of stock',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'in_stock' => $query->where('stock', '>', 0),
                        'low_stock' => $query->whereBetween('stock', [1, 10]),
                        'out_of_stock' => $query->where('stock', '<=', 0),
                        default => $query,
                    }),
                self::dateRangeFilter('created_at', 'Created'),
                self::dateRangeFilter('updated_at', 'Updated'),
            ])
            ->actionsColumnLabel('Actions')
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()
                        ->before(function (DeleteAction $action, Product $record): void {
                            if ($record->orderItems()->exists()) {
                                self::notifyProductsHaveOrders($action);
                            }
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, Collection $records): void {
                            if ($records->toQuery()->whereHas('orderItems')->exists()) {
                                self::notifyProductsHaveOrders($action);
                            }
                        }),
                ]),
            ]);
    }

    protected static function notifyProductsHaveOrders(Action $action): void
    {
        Notification::make()
            ->danger()
            ->title('Cannot delete products that have been ordered')
            ->body('Set their stock to 0 instead to keep the order history intact.')
            ->send();

        $action->halt();
    }
}
