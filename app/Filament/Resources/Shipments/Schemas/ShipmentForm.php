<?php

namespace App\Filament\Resources\Shipments\Schemas;

use App\Models\Shipment;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShipmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('order_id')
                    ->label('Order')
                    ->relationship('order', 'number')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('courier')
                    ->options(array_combine(Shipment::COURIERS, Shipment::COURIERS))
                    ->required(),
                TextInput::make('tracking_number')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                DateTimePicker::make('shipped_at'),
            ]);
    }
}
