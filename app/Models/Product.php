<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'name', 'description', 'price', 'stock'])]
class Product extends Model
{
    use HasFactory;
    /**
    // protected $fillable = ['category_id', 'name', 'description', 'price', 'stock'];
    *
    */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
