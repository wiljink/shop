<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Filament\Resources\Coupons\Pages\ViewCoupon;
use App\Models\Coupon;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CouponsResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_list_shows_coupons_with_peso_amount(): void
    {
        $coupon = Coupon::factory()->create(['discount_amount' => 1234.5]);

        Livewire::test(ListCoupons::class)
            ->assertCanSeeTableRecords([$coupon])
            ->assertSee('₱1,234.50');
    }

    public function test_can_create_coupon(): void
    {
        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'SAVE10', 'discount_amount' => 10, 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('coupons', ['code' => 'SAVE10', 'discount_amount' => '10.00']);
    }

    public function test_create_validates_input(): void
    {
        Coupon::factory()->create(['code' => 'TAKEN']);

        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => null, 'discount_amount' => 0])
            ->call('create')
            ->assertHasFormErrors(['code' => 'required', 'discount_amount' => 'min']);

        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'TAKEN', 'discount_amount' => 5])
            ->call('create')
            ->assertHasFormErrors(['code' => 'unique']);
    }

    public function test_can_edit_coupon(): void
    {
        $coupon = Coupon::factory()->create(['discount_amount' => 10]);

        Livewire::test(EditCoupon::class, ['record' => $coupon->getKey()])
            ->fillForm(['discount_amount' => 25, 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $coupon->refresh();
        $this->assertSame('25.00', $coupon->discount_amount);
        $this->assertFalse($coupon->is_active);
    }

    public function test_can_filter_by_active_status(): void
    {
        $active = Coupon::factory()->create(['is_active' => true]);
        $inactive = Coupon::factory()->inactive()->create();

        Livewire::test(ListCoupons::class)
            ->filterTable('is_active', true)
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$inactive]);
    }

    public function test_can_filter_by_expiry_date_range(): void
    {
        $soon = Coupon::factory()->create(['expires_at' => '2026-12-01']);
        $later = Coupon::factory()->create(['expires_at' => '2027-06-01']);

        Livewire::test(ListCoupons::class)
            ->filterTable('expires_at', ['expires_at_from' => '2027-01-01', 'expires_at_until' => null])
            ->assertCanSeeTableRecords([$later])
            ->assertCanNotSeeTableRecords([$soon]);
    }

    public function test_can_save_expiry_date(): void
    {
        $coupon = Coupon::factory()->create();

        Livewire::test(EditCoupon::class, ['record' => $coupon->getKey()])
            ->fillForm(['expires_at' => '2027-03-15'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('2027-03-15', $coupon->refresh()->expires_at->toDateString());
    }

    public function test_can_delete_coupon(): void
    {
        $coupon = Coupon::factory()->create();

        Livewire::test(ListCoupons::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($coupon));

        $this->assertModelMissing($coupon);
    }

    public function test_view_page_loads(): void
    {
        $coupon = Coupon::factory()->create();

        Livewire::test(ViewCoupon::class, ['record' => $coupon->getKey()])
            ->assertSuccessful();
    }
}
