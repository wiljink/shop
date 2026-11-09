<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusUpdated extends Notification
{
    public function __construct(
        public Order $order,
        public OrderStatus $status,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * @param  User  $notifiable
     */
    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Order {$this->order->number}: {$this->status->getLabel()}")
            ->greeting("Hi {$notifiable->name},");

        if ($this->status === OrderStatus::Cancelled) {
            $message->line("We're sorry to let you know that order {$this->order->number} has been cancelled.")
                ->line('If this is unexpected or you have any questions, just reply to this email and we will be glad to help.');
        } else {
            $message->line("Good news! Order {$this->order->number} is now {$this->status->getLabel()}.");
        }

        return $message
            ->action('View your order', route('orders.show', $this->order))
            ->line('Thank you for shopping with us.');
    }
}
