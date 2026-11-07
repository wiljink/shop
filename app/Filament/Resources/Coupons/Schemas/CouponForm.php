<?php

namespace App\Filament\Resources\Coupons\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            TextInput::make('discount_amount')
                ->required()
                ->numeric()
                ->minValue(0.01)
                ->prefix('₱'),
            DatePicker::make('expires_at')
                ->helperText('Leave empty for a coupon that never expires.'),
            Toggle::make('is_active')
                ->default(true),
        ]);
    }
}
