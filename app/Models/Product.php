<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['category_id', 'supplier_id', 'name', 'description', 'image', 'price', 'stock'])]
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, InteractsWithMedia;

    /**
     * Sample images, cycled by product id until products have their own uploads.
     *
     * @var list<string>
     */
    private const SAMPLE_IMAGES = ['tshirt', 'sneaker', 'headphones', 'mug', 'watch', 'plant'];

    /**
     * The product's uploaded image, or a placeholder when it has none.
     */
    public function imageUrl(): string
    {
        $media = $this->getMedia('products')
            ->first(fn (Media $media): bool => str_starts_with((string) $media->mime_type, 'image/'));

        if ($media) {
            return $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl();
        }

        return $this->image
            ? asset('storage/'.$this->image)
            : $this->sampleImageUrl();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('products')->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('products')
            ->fit(Fit::Contain, 300, 300, backgroundColor: '#ffffff')
            ->background('#ffffff');
    }

    public function sampleImageUrl(): string
    {
        return asset('images/'.self::SAMPLE_IMAGES[$this->id % count(self::SAMPLE_IMAGES)].'.svg');
    }

    public function isOutOfStock(): bool
    {
        return $this->stock < 1;
    }

    public function stockLabel(): string
    {
        return match (true) {
            $this->isOutOfStock() => __('Out of stock'),
            $this->stock <= 5 => __('Only :count left', ['count' => $this->stock]),
            default => __(':count in stock', ['count' => number_format($this->stock)]),
        };
    }

    public function stockClasses(): string
    {
        return match (true) {
            $this->isOutOfStock() => 'text-shop-danger',
            $this->stock <= 5 => 'text-shop-warning',
            default => 'text-shop-success',
        };
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsToMany<Order, $this>
     */
    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_items')
            ->withPivot(['product_name', 'unit_price', 'quantity', 'line_total'])
            ->withTimestamps();
    }
}
