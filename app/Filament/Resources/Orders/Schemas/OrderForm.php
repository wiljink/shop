<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class OrderForm
{
    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    protected static function customersOnly(Builder $query): Builder
    {
        return $query->customers();
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Customer')
                    ->relationship('user', 'name', modifyQueryUsing: self::customersOnly(...))
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('status')
                    ->options(OrderStatus::class)
                    ->default(OrderStatus::Pending)
                    ->disabled()
                    ->dehydrated(false)
                    ->native(false),
                TextEntry::make('status_badge')
                    ->label('Status')
                    ->state(fn (?Order $record): ?OrderStatus => $record?->status)
                    ->badge()
                    ->hiddenOn('create'),
                Repeater::make('items')
                    ->relationship('items')
                    ->columns(3)
                    ->minItems(1)
                    ->required()
                    ->addActionLabel('Add item')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('product_id')
                            ->label('Product')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $price = $state ? Product::find($state)?->price : null;

                                if ($price !== null) {
                                    $set('unit_price', $price);
                                }
                            }),
                        TextInput::make('quantity')
                            ->required()
                            ->integer()
                            ->minValue(1)
                            ->default(1),
                        TextInput::make('unit_price')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->prefix('₱'),
                    ])
                    ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => self::withSnapshot($data))
                    ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => self::withSnapshot($data)),
            ]);
    }

    /**
     * Add the product name and line total columns that the order_items table requires.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected static function withSnapshot(array $data): array
    {
        $data['product_name'] = Product::query()->findOrFail((int) $data['product_id'])->name;
        $data['line_total'] = number_format(
            (int) round($data['unit_price'] * 100) * (int) $data['quantity'] / 100,
            2,
            '.',
            '',
        );

        return $data;
    }
}
