<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $coupon_id
 * @property string $number
 * @property OrderStatus $status
 * @property numeric-string $subtotal
 * @property numeric-string $discount
 * @property numeric-string $total
 * @property string|null $notes
 * @property string|null $payment_session_id
 * @property Carbon|null $paid_at
 * @property Carbon|null $placed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'coupon_id',
        'number',
        'status',
        'subtotal',
        'discount',
        'total',
        'notes',
        'payment_session_id',
        'paid_at',
        'placed_at',
    ];

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => OrderStatus::Pending,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Record the order's creation as the first status history row.
     */
    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => $order->status,
                'changed_by' => Auth::id(),
            ]);
        });
    }

    /**
     * Generate an order number that is not used yet.
     */
    public static function generateNumber(): string
    {
        do {
            $number = 'ORD-'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        } while (static::where('number', $number)->exists());

        return $number;
    }

    /**
     * Set the subtotal, discount and total from the order's items.
     *
     * The discount never exceeds the subtotal, so the total is never negative.
     */
    public function recalculateTotals(): void
    {
        $subtotalCentavos = (int) round($this->items()->sum('line_total') * 100);
        $discountCentavos = min((int) round((float) $this->discount * 100), $subtotalCentavos);

        $this->update([
            'subtotal' => number_format($subtotalCentavos / 100, 2, '.', ''),
            'discount' => number_format($discountCentavos / 100, 2, '.', ''),
            'total' => number_format(($subtotalCentavos - $discountCentavos) / 100, 2, '.', ''),
        ]);
    }

    /**
     * Apply a coupon to this pending order, replacing any coupon already applied.
     *
     * @throws InvalidArgumentException
     */
    public function applyCoupon(Coupon $coupon): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new InvalidArgumentException('Coupons can only be applied to pending orders.');
        }

        if (! Coupon::active()->whereKey($coupon->getKey())->exists()) {
            throw new InvalidArgumentException("Coupon {$coupon->code} is not active.");
        }

        $this->coupon_id = $coupon->getKey();
        $this->discount = (string) $coupon->discount_amount;
        $this->recalculateTotals();
    }

    /**
     * Remove the applied coupon from this pending order.
     *
     * @throws InvalidArgumentException
     */
    public function removeCoupon(): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new InvalidArgumentException('Coupons can only be removed from pending orders.');
        }

        $this->coupon_id = null;
        $this->discount = '0.00';
        $this->recalculateTotals();
    }

    /**
     * Move the order to a new status, refusing transitions the status rules do not allow.
     *
     * The change is recorded in the status history; $by defaults to the signed-in user
     * and stays null when the system makes the change. $attributes are written in the
     * same update as the status. The update only applies while the stored status is still
     * the one this model holds, so a concurrent change makes it throw instead of
     * overwriting the other change.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws InvalidArgumentException
     */
    public function moveTo(OrderStatus $status, ?User $by = null, array $attributes = []): void
    {
        $from = $this->status;

        if (! $from->canMoveTo($status)) {
            throw new InvalidArgumentException(
                "An order cannot move from {$from->value} to {$status->value}."
            );
        }

        $changedBy = $by?->getKey() ?? Auth::id();

        DB::transaction(function () use ($from, $status, $changedBy, $attributes): void {
            $moved = static::whereKey($this->getKey())
                ->where('status', $from->value)
                ->update([...$attributes, 'status' => $status->value, 'updated_at' => now()]);

            if ($moved === 0) {
                throw new InvalidArgumentException(
                    "Order {$this->number} is no longer {$from->value}, so it cannot move to {$status->value}."
                );
            }

            $this->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $status,
                'changed_by' => $changedBy,
            ]);
        });

        $this->refresh();

        OrderStatusChanged::dispatch($this, $from, $status);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at')->latest('id');
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'order_items')
            ->withPivot(['product_name', 'unit_price', 'quantity', 'line_total'])
            ->withTimestamps();
    }
}
