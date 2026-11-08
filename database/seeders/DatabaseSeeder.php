<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call(CatalogSeeder::class);
        $this->call(CouponSeeder::class);
        Coupon::factory(20)->create();

        User::factory(3)->create()->each(function (User $customer) use ($admin): void {
            Order::factory(fake()->numberBetween(2, 4))
                ->for($customer)
                ->withHistory($admin)
                ->state(fn (): array => ['status' => fake()->randomElement(OrderStatus::cases())])
                ->create()
                ->each(fn (Order $order) => $this->seedOrderItems($order));
        });

        $this->call(SupplierSeeder::class);
        Supplier::factory(10)->create();
        $this->call(ShipmentSeeder::class);
    }

    /**
     * Attach 1–5 distinct products to the order and set its totals to the sum of the line totals.
     */
    private function seedOrderItems(Order $order): void
    {
        $subtotalInCents = 0;

        Product::inRandomOrder()
            ->limit(fake()->numberBetween(1, 5))
            ->get()
            ->each(function (Product $product) use ($order, &$subtotalInCents): void {
                $quantity = fake()->numberBetween(1, 3);
                $lineTotalInCents = (int) round($product->price * 100) * $quantity;
                $subtotalInCents += $lineTotalInCents;

                OrderItem::factory()
                    ->for($order)
                    ->for($product)
                    ->create([
                        'product_name' => $product->name,
                        'unit_price' => $product->price,
                        'quantity' => $quantity,
                        'line_total' => $lineTotalInCents / 100,
                    ]);
            });

        $order->update([
            'subtotal' => $subtotalInCents / 100,
            'total' => $subtotalInCents / 100,
        ]);
    }
}
