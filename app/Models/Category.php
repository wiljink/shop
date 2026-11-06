<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable('name')]
class Category extends Model
{
    use HasFactory;

    // protected $fillable = ['name'];--old school way
    // @return HasMany<Product>
    
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
