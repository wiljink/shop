<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProducts;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\HasMedia;
use Tests\TestCase;

class ProductMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function submit(array $files)
    {
        return Livewire::test(CreateProducts::class)
            ->fillForm([
                'category_id' => Category::factory()->create()->id,
                'name' => 'Mug',
                'price' => 10,
                'stock' => 1,
                'media' => $files,
            ])
            ->call('create');
    }

    public function test_product_is_a_media_holder_with_a_products_collection(): void
    {
        $product = Product::factory()->create();

        $this->assertInstanceOf(HasMedia::class, $product);

        $product->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('products');

        $this->assertCount(1, $product->getMedia('products'));
    }

    public function test_image_url_prefers_media_then_legacy_column_then_placeholder(): void
    {
        $product = Product::factory()->create(['image' => 'products/legacy.jpg']);
        $this->assertSame(asset('storage/products/legacy.jpg'), $product->imageUrl());

        $product->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('products');
        $product->refresh();
        $this->assertStringContainsString('/storage/', $product->imageUrl());
        $this->assertStringNotContainsString('legacy.jpg', $product->imageUrl());

        $bare = Product::factory()->create(['image' => null]);
        $this->assertSame($bare->sampleImageUrl(), $bare->imageUrl());
    }

    public function test_image_url_ignores_non_image_media(): void
    {
        $product = Product::factory()->create(['image' => null]);
        $product->addMedia(UploadedFile::fake()->create('spec.pdf', 10, 'application/pdf'))->toMediaCollection('products');

        $this->assertSame($product->sampleImageUrl(), $product->refresh()->imageUrl());
    }

    public function test_up_to_five_files_can_be_uploaded(): void
    {
        $files = array_map(fn (int $i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 5));

        $this->submit($files)->assertHasNoFormErrors();

        $this->assertCount(5, Product::firstOrFail()->getMedia('products'));
    }

    public function test_more_than_five_files_are_rejected(): void
    {
        $files = array_map(fn (int $i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 6));

        $this->submit($files)->assertHasFormErrors(['media']);
    }

    public function test_pdf_is_accepted(): void
    {
        $this->submit([UploadedFile::fake()->create('spec.pdf', 10, 'application/pdf')])
            ->assertHasNoFormErrors();
    }

    public function test_disallowed_file_types_are_rejected(): void
    {
        $this->submit([UploadedFile::fake()->create('run.exe', 10, 'application/x-msdownload')])
            ->assertHasFormErrors(['media']);
    }

    public function test_upload_limits_are_500mb_per_file_and_five_files(): void
    {
        $field = Livewire::test(CreateProducts::class)->instance()->getSchema('form')->getComponent('media');

        $this->assertSame(512000, $field->getMaxSize());
        $this->assertSame(5, $field->getMaxFiles());
        $this->assertContains('max:512000', config('livewire.temporary_file_upload.rules'));
    }

    public function test_products_table_has_a_thumbnail_column(): void
    {
        Livewire::test(ListProducts::class)->assertTableColumnExists('media');
    }
}
