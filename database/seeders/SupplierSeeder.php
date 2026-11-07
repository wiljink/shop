<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Sample suppliers: category name => [supplier name, email, phone].
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const SUPPLIERS = [
        'Apparel' => ['Manila Textile Trading', 'orders@manilatextile.test', '+63 917 555 0101'],
        'Footwear' => ['Marikina Shoe Works', 'sales@marikinashoes.test', '+63 918 555 0102'],
        'Electronics' => ['Cebu Tech Distribution', 'hello@cebutech.test', '+63 919 555 0103'],
        'Home & Kitchen' => ['Davao Home Supply', 'supply@davaohome.test', '+63 920 555 0104'],
        'Accessories' => ['Makati Accessories Hub', 'trade@makatihub.test', '+63 921 555 0105'],
    ];

    /**
     * Seed suppliers and link each category's products to its supplier.
     */
    public function run(): void
    {
        foreach (self::SUPPLIERS as $categoryName => [$name, $email, $phone]) {
            $supplier = Supplier::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'phone' => $phone],
            );

            Category::where('name', $categoryName)
                ->first()
                ?->products()
                ->whereNull('supplier_id')
                ->update(['supplier_id' => $supplier->id]);
        }
    }
}
