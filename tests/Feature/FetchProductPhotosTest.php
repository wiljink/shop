<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FetchProductPhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_an_api_key_it_uses_the_curated_photo_list(): void
    {
        Storage::fake('public');
        config(['services.pexels.key' => null]);

        Http::fake([
            'dummyjson.com/*' => Http::response(['thumbnail' => 'https://cdn.test/158/thumbnail.png']),
            'cdn.test/*' => Http::response(UploadedFile::fake()->image('x.png')->getContent()),
            'commons.wikimedia.org/*' => Http::response(UploadedFile::fake()->image('y.jpg')->getContent()),
        ]);

        $dummyJson = Product::factory()->create(['name' => 'Polarized Sunglasses']);
        $commons = Product::factory()->create(['name' => 'Baseball Cap']);
        $unlisted = Product::factory()->create(['name' => 'Cotton Chino Shorts']);

        $this->artisan('products:fetch-photos')->assertSuccessful();

        $this->assertCount(1, $dummyJson->getMedia('products'));
        $this->assertCount(1, $commons->getMedia('products'));
        $this->assertCount(0, $unlisted->getMedia('products'));
    }

    public function test_it_attaches_a_photo_to_each_product_without_one(): void
    {
        Storage::fake('public');
        config(['services.pexels.key' => 'test-key']);

        Http::fake([
            'api.pexels.com/*' => Http::response(['photos' => [[
                'url' => 'https://pexels.test/photo/1',
                'photographer' => 'Jane',
                'src' => ['large' => 'https://images.pexels.test/1.jpg'],
            ]]]),
            'images.pexels.test/*' => Http::response(UploadedFile::fake()->image('x.jpg')->getContent()),
        ]);

        $product = Product::factory()->create();
        $withPhoto = Product::factory()->create();
        $withPhoto->addMedia(UploadedFile::fake()->image('keep.jpg'))->toMediaCollection('products');

        $this->artisan('products:fetch-photos')->assertSuccessful();

        $this->assertCount(1, $product->getMedia('products'));
        $this->assertSame('keep.jpg', $withPhoto->getFirstMedia('products')->file_name);
    }
}
