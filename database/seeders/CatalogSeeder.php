<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class CatalogSeeder extends Seeder
{
    /**
     * Sample catalog: category name => list of [name, price, description, placeholder icon].
     *
     * @var array<string, list<array{0: string, 1: float, 2: string, 3: string}>>
     */
    public const CATALOG = [
        'Apparel' => [
            ['Classic White T-Shirt', 349.00, 'Soft cotton crew-neck tee with a relaxed fit.', 'tshirt'],
            ['Slim Fit Denim Jeans', 1299.00, 'Mid-rise stretch denim in a dark indigo wash.', 'tshirt'],
            ['Pullover Hoodie', 999.00, 'Heavyweight fleece hoodie with a kangaroo pocket.', 'tshirt'],
            ['Linen Button-Up Shirt', 799.00, 'Breathable linen shirt, ideal for warm weather.', 'tshirt'],
            ['Cotton Chino Shorts', 649.00, 'Everyday chino shorts with a tailored cut.', 'tshirt'],
            ['Polo Shirt', 549.00, 'Piqué cotton polo with a ribbed collar.', 'tshirt'],
            ['Lightweight Windbreaker', 1499.00, 'Water-resistant jacket that packs into its own pocket.', 'tshirt'],
            ['Wool Blend Sweater', 1199.00, 'Warm knit sweater with a classic crew neck.', 'tshirt'],
            ['Jogger Sweatpants', 749.00, 'Tapered joggers with an elastic cuff and drawstring.', 'tshirt'],
            ['Floral Summer Dress', 1099.00, 'Flowy midi dress with a floral print.', 'tshirt'],
        ],
        'Footwear' => [
            ['Canvas Low-Top Sneakers', 1299.00, 'Classic canvas sneakers with a vulcanized sole.', 'sneaker'],
            ['Running Shoes', 2999.00, 'Cushioned running shoes with a breathable mesh upper.', 'sneaker'],
            ['Leather Loafers', 2499.00, 'Slip-on loafers in smooth full-grain leather.', 'sneaker'],
            ['Rubber Flip-Flops', 249.00, 'Lightweight flip-flops for the beach or the pool.', 'sneaker'],
            ['Hiking Boots', 3499.00, 'Waterproof boots with a grippy all-terrain outsole.', 'sneaker'],
            ['Slide Sandals', 499.00, 'Padded slides for easy everyday wear.', 'sneaker'],
            ['High-Top Basketball Shoes', 3299.00, 'Ankle-support shoes with responsive cushioning.', 'sneaker'],
            ['Suede Chelsea Boots', 2799.00, 'Elastic-sided boots in soft brown suede.', 'sneaker'],
            ['Slip-On Casual Shoes', 899.00, 'Easy slip-ons with a cushioned insole.', 'sneaker'],
            ['Trail Running Shoes', 3199.00, 'Rugged shoes built for uneven terrain.', 'sneaker'],
        ],
        'Electronics' => [
            ['Wireless Bluetooth Headphones', 1999.00, 'Over-ear headphones with up to 30 hours of battery.', 'headphones'],
            ['True Wireless Earbuds', 1499.00, 'Compact earbuds with a charging case and touch controls.', 'headphones'],
            ['Portable Bluetooth Speaker', 1799.00, 'Water-resistant speaker with punchy bass.', 'headphones'],
            ['20,000mAh Power Bank', 1299.00, 'High-capacity power bank with fast charging.', 'headphones'],
            ['Smartwatch Fitness Tracker', 2499.00, 'Heart-rate, sleep and step tracking with a bright display.', 'watch'],
            ['Mechanical Keyboard', 2799.00, 'Hot-swappable mechanical keyboard with tactile switches.', 'headphones'],
            ['Wireless Optical Mouse', 599.00, 'Quiet, ergonomic mouse with a USB receiver.', 'headphones'],
            ['USB-C Charging Cable (2m)', 299.00, 'Braided USB-C cable supporting fast charging.', 'headphones'],
            ['Webcam 1080p', 1599.00, 'Full HD webcam with a built-in microphone.', 'headphones'],
            ['LED Desk Lamp', 899.00, 'Dimmable desk lamp with three color temperatures.', 'headphones'],
        ],
        'Home & Kitchen' => [
            ['Ceramic Coffee Mug', 249.00, 'Hand-glazed 350 ml mug that is dishwasher safe.', 'mug'],
            ['Stainless Steel Water Bottle', 699.00, 'Double-wall insulated bottle that keeps drinks cold for 24 hours.', 'mug'],
            ['Non-Stick Frying Pan', 1199.00, '28 cm frying pan with a heat-resistant handle.', 'mug'],
            ['Chef\'s Knife', 1499.00, '20 cm stainless steel knife with a balanced grip.', 'mug'],
            ['Bamboo Cutting Board', 549.00, 'Sturdy bamboo board with a juice groove.', 'mug'],
            ['Cotton Bath Towel Set', 999.00, 'Set of two absorbent cotton bath towels.', 'plant'],
            ['Scented Soy Candle', 399.00, 'Hand-poured soy candle with a vanilla scent.', 'plant'],
            ['Glass Food Storage Set', 899.00, 'Five airtight glass containers with snap lids.', 'mug'],
            ['French Press Coffee Maker', 1099.00, '1 liter borosilicate glass French press.', 'mug'],
            ['Throw Pillow Cover', 299.00, 'Textured cotton cover for a 45 x 45 cm cushion.', 'plant'],
        ],
        'Accessories' => [
            ['Minimalist Analog Watch', 2199.00, 'Stainless steel watch with a sapphire-coated glass.', 'watch'],
            ['Leather Bifold Wallet', 899.00, 'Slim wallet with RFID-blocking card slots.', 'watch'],
            ['Canvas Backpack', 1799.00, 'Water-resistant 20-liter backpack with a laptop sleeve.', 'watch'],
            ['Polarized Sunglasses', 999.00, 'UV400 sunglasses with a lightweight frame.', 'watch'],
            ['Woven Leather Belt', 649.00, 'Braided belt with a brushed metal buckle.', 'watch'],
            ['Baseball Cap', 399.00, 'Adjustable cotton cap with an embroidered logo.', 'tshirt'],
            ['Wool Winter Scarf', 599.00, 'Soft knit scarf in a classic plaid pattern.', 'tshirt'],
            ['Tote Bag', 449.00, 'Heavy-duty canvas tote for groceries or books.', 'tshirt'],
            ['Beaded Bracelet', 349.00, 'Handmade beaded bracelet with an adjustable cord.', 'watch'],
            ['Travel Passport Holder', 499.00, 'Faux-leather holder for your passport and boarding pass.', 'watch'],
        ],
    ];

    /**
     * Seed the sample catalog.
     */
    public function run(): void
    {
        foreach (self::CATALOG as $categoryName => $products) {
            $category = Category::create(['name' => $categoryName]);

            foreach ($products as [$name, $price, $description, $icon]) {
                Product::factory()->for($category)->create([
                    'name' => $name,
                    'price' => $price,
                    'description' => $description,
                    'image' => self::placeholderPath($icon),
                ]);
            }
        }
    }

    /**
     * Copy a bundled placeholder icon onto the public disk and return its path.
     */
    public static function placeholderPath(string $icon): string
    {
        $path = "products/placeholders/{$icon}.svg";

        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, File::get(public_path("images/{$icon}.svg")));
        }

        return $path;
    }
}
