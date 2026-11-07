<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_with_an_image_uses_its_stored_file(): void
    {
        $product = Product::factory()->create(['image' => 'products/shirt.jpg']);

        $this->assertSame(asset('storage/products/shirt.jpg'), $product->imageUrl());
    }

    public function test_a_product_without_an_image_falls_back_to_a_placeholder(): void
    {
        $product = Product::factory()->create(['image' => null]);

        $this->assertSame($product->sampleImageUrl(), $product->imageUrl());
    }

    public function test_the_seeded_catalog_assigns_every_product_an_image_that_exists(): void
    {
        Storage::fake('public');

        $this->seed(CatalogSeeder::class);

        $this->assertSame(0, Product::whereNull('image')->count());

        Product::all()->each(fn (Product $product) => Storage::disk('public')->assertExists($product->image));
    }
}
