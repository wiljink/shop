<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use InvalidArgumentException;

class OrderCouponActions
{
    /**
     * Apply and remove a coupon, both shown only on pending orders.
     *
     * @return list<Action>
     */
    public static function make(): array
    {
        return [self::apply(), self::remove()];
    }

    protected static function apply(): Action
    {
        return Action::make('applyCoupon')
            ->label('Apply coupon')
            ->icon('heroicon-o-ticket')
            ->color('gray')
            ->visible(fn (Model $record): bool => $record instanceof Order && $record->status === OrderStatus::Pending)
            ->fillForm(fn (Order $record): array => ['coupon_id' => $record->coupon_id])
            ->schema([
                Select::make('coupon_id')
                    ->label('Coupon')
                    ->options(fn (): array => Coupon::active()
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(fn (Coupon $coupon): array => [
                            $coupon->id => "{$coupon->code} — ".Number::currency((float) $coupon->discount_amount, 'PHP'),
                        ])
                        ->all())
                    ->searchable()
                    ->required(),
            ])
            ->action(function (Order $record, array $data): void {
                try {
                    $record->applyCoupon(Coupon::query()->findOrFail((int) $data['coupon_id']));
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title("Coupon applied to order {$record->number}")->success()->send();
            });
    }

    protected static function remove(): Action
    {
        return Action::make('removeCoupon')
            ->label('Remove coupon')
            ->icon('heroicon-o-x-mark')
            ->color('gray')
            ->requiresConfirmation()
            ->visible(fn (Model $record): bool => $record instanceof Order
                && $record->status === OrderStatus::Pending
                && $record->coupon_id !== null)
            ->action(function (Order $record): void {
                try {
                    $record->removeCoupon();
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title("Coupon removed from order {$record->number}")->success()->send();
            });
    }
}
