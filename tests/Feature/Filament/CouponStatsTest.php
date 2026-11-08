<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Filament\Resources\Coupons\Widgets\CouponStats;
use App\Models\Coupon;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CouponStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_active_scope_excludes_inactive_and_expired_coupons(): void
    {
        Coupon::factory()->create(['is_active' => true, 'expires_at' => null]);
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()->addDays(30)]);
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()]);
        Coupon::factory()->create(['is_active' => false, 'expires_at' => today()->addDays(30)]);
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()->subDay()]);

        $this->assertSame(3, Coupon::active()->count());
    }

    public function test_near_expiry_scope_only_counts_active_coupons_expiring_within_seven_days(): void
    {
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()]);
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()->addDays(7)]);
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()->addDays(8)]);
        Coupon::factory()->create(['is_active' => true, 'expires_at' => null]);
        Coupon::factory()->create(['is_active' => false, 'expires_at' => today()->addDays(2)]);
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()->subDay()]);

        $this->assertSame(2, Coupon::nearExpiry()->count());
    }

    public function test_widget_shows_both_stats(): void
    {
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()->addDays(3)]);
        Coupon::factory()->create(['is_active' => true, 'expires_at' => today()->addDays(60)]);

        Livewire::test(CouponStats::class)
            ->assertSee('Active coupons')
            ->assertSee('Near expiry');
    }

    public function test_list_page_renders_the_widget(): void
    {
        Livewire::test(ListCoupons::class)
            ->assertSeeLivewire(CouponStats::class);
    }
}
