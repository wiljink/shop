<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

#[Signature('products:fetch-photos {--force : Replace products that already have a photo} {--dry-run : Show matches without saving}')]
#[Description('Download a reviewed photo for each product (Pexels search when PEXELS_API_KEY is set, otherwise the curated list)')]
class FetchProductPhotos extends Command
{
    /**
     * Hand-reviewed photo for each product: a DummyJSON product id, or a Wikimedia Commons file title.
     * Products missing here have no suitable free photo and keep their placeholder.
     *
     * @var array<string, array{dummyjson?: int, commons?: string}>
     */
    private const PHOTOS = [
        'Classic White T-Shirt' => ['commons' => 'T-Shirt Wikipedia white.jpg'],
        'Pullover Hoodie' => ['commons' => 'Hoodie m7agar.jpg'],
        'Linen Button-Up Shirt' => ['dummyjson' => 87],
        'Lightweight Windbreaker' => ['commons' => 'Windbreaker Jacket, Hood Outside.jpg'],
        'Wool Blend Sweater' => ['commons' => 'Swiss Army Wool Sweater (15695462777).jpg'],
        'Jogger Sweatpants' => ['commons' => 'Tracksuit bottoms.jpg'],
        'Floral Summer Dress' => ['dummyjson' => 163],
        'Canvas Low-Top Sneakers' => ['dummyjson' => 90],
        'Running Shoes' => ['dummyjson' => 91],
        'Leather Loafers' => ['commons' => 'A Penny Loafer.jpg'],
        'Rubber Flip-Flops' => ['commons' => 'Zombies flip flops.jpg'],
        'Hiking Boots' => ['commons' => 'Jack Wolfskin, OutDoor 2018, Friedrichshafen (1X7A0425).jpg'],
        'High-Top Basketball Shoes' => ['dummyjson' => 88],
        'Suede Chelsea Boots' => ['commons' => 'Chelsea boot, black.jpg'],
        'Slip-On Casual Shoes' => ['commons' => 'Leguano Barefoot Slip-On Shoes - Top View.jpg'],
        'Trail Running Shoes' => ['dummyjson' => 92],
        'Wireless Bluetooth Headphones' => ['dummyjson' => 101],
        'True Wireless Earbuds' => ['dummyjson' => 100],
        'Portable Bluetooth Speaker' => ['dummyjson' => 103],
        '20,000mAh Power Bank' => ['dummyjson' => 105],
        'Smartwatch Fitness Tracker' => ['dummyjson' => 106],
        'Mechanical Keyboard' => ['commons' => 'Mechanical keyboard example.jpg'],
        'Wireless Optical Mouse' => ['commons' => 'A wireless computer mouse.jpg'],
        'USB-C Charging Cable (2m)' => ['dummyjson' => 104],
        'Webcam 1080p' => ['commons' => 'Webcam on computer screen.jpg'],
        'Ceramic Coffee Mug' => ['dummyjson' => 49],
        'Stainless Steel Water Bottle' => ['commons' => 'Stainless Steel Water Bottle.jpg'],
        'Non-Stick Frying Pan' => ['dummyjson' => 68],
        "Chef's Knife" => ['dummyjson' => 64],
        'Bamboo Cutting Board' => ['dummyjson' => 53],
        'Cotton Bath Towel Set' => ['commons' => 'Zusammengelegte Handtücher.jpg'],
        'Scented Soy Candle' => ['commons' => 'Single plain soy candle.jpg'],
        'French Press Coffee Maker' => ['commons' => 'French Press coffee making 17.jpg'],
        'Minimalist Analog Watch' => ['dummyjson' => 94],
        'Leather Bifold Wallet' => ['commons' => 'Aarong leather wallet.jpg'],
        'Canvas Backpack' => ['dummyjson' => 175],
        'Polarized Sunglasses' => ['dummyjson' => 158],
        'Woven Leather Belt' => ['commons' => 'Germany Belt-and-Buckle-02.jpg'],
        'Baseball Cap' => ['commons' => 'Baseball cap.jpg'],
        'Wool Winter Scarf' => ['commons' => 'Alpaca wool scarf.JPG'],
        'Tote Bag' => ['dummyjson' => 173],
        'Beaded Bracelet' => ['commons' => 'Bracelet 11-o.lau-F180.LA1029.jpg'],
        'Travel Passport Holder' => ['commons' => 'Dutch passport holder, Rotterdam-Centrum, Rotterdam (2021) 02.jpg'],
    ];

    public function handle(): int
    {
        $key = config('services.pexels.key');
        $credits = [];

        foreach (Product::orderBy('id')->get() as $product) {
            if (! $this->option('force') && $product->hasMedia('products')) {
                $this->line("#{$product->id} {$product->name}: already has a photo, skipped");

                continue;
            }

            $photo = $key ? $this->searchPexels($key, $product->name) : $this->curatedPhoto($product->name);

            if (! $photo) {
                if ($this->option('force') && ! $this->option('dry-run')) {
                    $product->clearMediaCollection('products');
                }

                $this->warn("#{$product->id} {$product->name}: no photo, using placeholder");

                continue;
            }

            $this->info("#{$product->id} {$product->name}: {$photo['url']}");
            $credits[$product->id] = ['product' => $product->name, 'photographer' => $photo['photographer'], 'source' => $photo['url']];

            if ($this->option('dry-run')) {
                continue;
            }

            $extension = pathinfo((string) parse_url($photo['src'], PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';

            $product->clearMediaCollection('products');
            $product->addMediaFromString($this->client()->get($photo['src'])->throw()->body())
                ->usingFileName("{$product->id}.{$extension}")
                ->toMediaCollection('products');
        }

        if (! $this->option('dry-run') && $credits) {
            Storage::disk('public')->put('products/photos/credits.json', json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        }

        return self::SUCCESS;
    }

    /**
     * @return array{url: string, photographer: string, src: string}|null
     */
    private function searchPexels(string $key, string $query): ?array
    {
        $response = Http::withHeaders(['Authorization' => $key])
            ->get('https://api.pexels.com/v1/search', [
                'query' => $query,
                'per_page' => 1,
                'orientation' => 'square',
            ]);

        $photo = $response->successful() ? $response->json('photos.0') : null;

        return $photo ? ['url' => $photo['url'], 'photographer' => $photo['photographer'], 'src' => $photo['src']['large']] : null;
    }

    /**
     * @return array{url: string, photographer: string, src: string}|null
     */
    private function curatedPhoto(string $productName): ?array
    {
        $entry = self::PHOTOS[$productName] ?? null;

        if (isset($entry['dummyjson'])) {
            $thumbnail = $this->client()->get("https://dummyjson.com/products/{$entry['dummyjson']}", ['select' => 'thumbnail'])->json('thumbnail');

            return $thumbnail
                ? ['url' => "https://dummyjson.com/products/{$entry['dummyjson']}", 'photographer' => 'DummyJSON sample catalog', 'src' => $thumbnail]
                : null;
        }

        if (isset($entry['commons'])) {
            usleep(1_500_000); // stay under Wikimedia's rate limit

            $file = rawurlencode(str_replace(' ', '_', $entry['commons']));

            return [
                'url' => "https://commons.wikimedia.org/wiki/File:{$file}",
                'photographer' => 'Wikimedia Commons contributor (license on the file page)',
                'src' => "https://commons.wikimedia.org/wiki/Special:FilePath/{$file}?width=800",
            ];
        }

        return null;
    }

    private function client(): PendingRequest
    {
        return Http::timeout(60)->retry(3, 2000)->withUserAgent('ShopImageFetcher/1.0 (local development)');
    }
}
