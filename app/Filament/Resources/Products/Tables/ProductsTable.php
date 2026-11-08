<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Filters\DateRangeFilter;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Stack::make([
                    SpatieMediaLibraryImageColumn::make('media')
                        ->label('Image')
                        ->collection('products')
                        ->conversion('thumb')
                        ->limit(1)
                        ->defaultImageUrl(fn (Product $record): string => $record->sampleImageUrl())
                        ->imageHeight('9rem')
                        ->extraImgAttributes(['class' => 'w-full rounded-lg object-contain']),
                    TextColumn::make('name')
                        ->weight(FontWeight::Bold)
                        ->searchable()
                        ->sortable(),
                    TextColumn::make('category.name')
                        ->badge()
                        ->color('gray')
                        ->searchable(),
                    Split::make([
                        TextColumn::make('price')
                            ->formatStateUsing(fn ($state): string => '₱'.number_format($state, 2))
                            ->weight(FontWeight::SemiBold)
                            ->sortable(),
                        TextColumn::make('stock')
                            ->badge()
                            ->formatStateUsing(fn (Product $record): string => $record->stockLabel())
                            ->color(fn (Product $record): string => match (true) {
                                $record->isOutOfStock() => 'danger',
                                $record->stock <= 5 => 'warning',
                                default => 'success',
                            })
                            ->alignEnd()
                            ->sortable(),
                    ]),
                    TextColumn::make('created_at')
                        ->dateTime()
                        ->prefix('Created: ')
                        ->color('gray')
                        ->size(TextSize::ExtraSmall)
                        ->sortable(),
                    TextColumn::make('updated_at')
                        ->dateTime()
                        ->prefix('Updated: ')
                        ->state(fn (Product $record) => $record->updated_at?->isSameDay($record->created_at) ? null : $record->updated_at)
                        ->placeholder('-')
                        ->color('gray')
                        ->size(TextSize::ExtraSmall)
                        ->sortable(),
                ])->space(2),
            ])
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
                '2xl' => 4,
            ])
            ->paginated([12, 24, 48, 'all'])
            ->defaultPaginationPageOption(12)
            ->filters([
                SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('supplier')
                    ->relationship('supplier', 'name')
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
                DateRangeFilter::make('created_at', 'Created'),
                DateRangeFilter::make('updated_at', 'Updated'),
            ])
            ->actionsColumnLabel('Actions')
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Product $record): void {
                        if ($record->orderItems()->exists()) {
                            self::notifyProductsHaveOrders($action);
                        }
                    }),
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
