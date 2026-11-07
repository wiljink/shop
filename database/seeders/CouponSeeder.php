<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::factory()->create(['code' => 'WELCOME50', 'discount_amount' => 50]);
        Coupon::factory()->create(['code' => 'SAVE100', 'discount_amount' => 100]);
        Coupon::factory()->inactive()->create(['code' => 'EXPIRED25', 'discount_amount' => 25]);
    }
}
