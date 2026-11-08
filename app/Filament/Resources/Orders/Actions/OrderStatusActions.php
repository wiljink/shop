<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class OrderStatusActions
{
    /**
     * One confirmable action per status move, each shown only when the move is allowed.
     *
     * @return list<Action>
     */
    public static function make(): array
    {
        return [
            self::move('markAsPaid', 'Mark as paid', OrderStatus::Paid, 'success', 'heroicon-o-banknotes'),
            self::move('ship', 'Ship', OrderStatus::Shipped, 'warning', 'heroicon-o-truck'),
            self::move('markAsDelivered', 'Mark as delivered', OrderStatus::Delivered, 'success', 'heroicon-o-check-circle'),
            self::move('cancel', 'Cancel', OrderStatus::Cancelled, 'danger', 'heroicon-o-x-circle'),
        ];
    }

    protected static function move(string $name, string $label, OrderStatus $target, string $color, string $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->icon($icon)
            ->requiresConfirmation()
            ->visible(fn (Model $record): bool => $record instanceof Order && $record->status->canMoveTo($target))
            ->action(function (Order $record) use ($target): void {
                try {
                    $record->moveTo($target);
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title("Order {$record->number} is now {$target->getLabel()}")->success()->send();
            });
    }
}
