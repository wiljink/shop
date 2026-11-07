<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'discount_amount',
        'expires_at',
        'is_active',
    ];

    /**
     * Coupons that are switched on and have not expired yet.
     *
     * @param  Builder<Coupon>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhereDate('expires_at', '>=', today()));
    }

    /**
     * Active coupons that expire within the given number of days.
     *
     * @param  Builder<Coupon>  $query
     */
    #[Scope]
    protected function nearExpiry(Builder $query, int $days = 7): void
    {
        $query->active()
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', today()->addDays($days));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_amount' => 'decimal:2',
            'expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
