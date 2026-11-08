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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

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
        'number',
        'status',
        'subtotal',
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
        'status' => 'pending',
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
     * Set the subtotal and total from the order's items.
     */
    public function recalculateTotals(): void
    {
        $subtotal = $this->items()->sum('line_total');

        $this->update([
            'subtotal' => $subtotal,
            'total' => $subtotal,
        ]);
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
