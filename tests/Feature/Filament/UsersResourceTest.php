<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use STS\FilamentImpersonate\Facades\Impersonation;
use Tests\TestCase;

class UsersResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->admin = User::factory()->superAdmin()->create();
        $this->actingAs($this->admin);
    }

    public function test_list_shows_users(): void
    {
        $user = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$this->admin, $user]);
    }

    public function test_can_create_a_user_with_a_hashed_password(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'New Admin', 'email' => 'new.admin@example.com', 'password' => 'secret-pass-123'])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'new.admin@example.com')->firstOrFail();

        $this->assertNotSame('secret-pass-123', $user->password);
        $this->assertTrue(Hash::check('secret-pass-123', $user->password));
    }

    public function test_users_created_by_an_admin_are_employees(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Staff Member', 'email' => 'staff@example.com', 'password' => 'secret-pass-123'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(User::where('email', 'staff@example.com')->firstOrFail()->is_employee);
    }

    public function test_can_assign_roles_when_creating_and_editing_a_user(): void
    {
        $staff = Role::findOrCreate('staff', 'web');
        $manager = Role::findOrCreate('manager', 'web');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Role User',
                'email' => 'role.user@example.com',
                'password' => 'secret-pass-123',
                'roles' => [$staff->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'role.user@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('staff'));

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['roles' => [$manager->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertTrue($user->hasRole('manager'));
        $this->assertFalse($user->hasRole('staff'));
    }

    public function test_create_validates_input(): void
    {
        $existing = User::factory()->create();

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => null, 'email' => $existing->email, 'password' => 'short'])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'email' => 'unique', 'password' => 'min']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'No Password', 'email' => 'nopass@example.com', 'password' => null])
            ->call('create')
            ->assertHasFormErrors(['password' => 'required']);
    }

    public function test_editing_without_a_password_keeps_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'original-pass-1']);

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['name' => 'Renamed User', 'password' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertSame('Renamed User', $user->name);
        $this->assertTrue(Hash::check('original-pass-1', $user->password));
    }

    public function test_editing_with_a_password_changes_it(): void
    {
        $user = User::factory()->create(['password' => 'original-pass-1']);

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['password' => 'brand-new-pass-2'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('brand-new-pass-2', $user->fresh()->password));
    }

    public function test_view_page_loads(): void
    {
        $user = User::factory()->create();

        Livewire::test(ViewUser::class, ['record' => $user->getKey()])
            ->assertSuccessful()
            ->assertSee($user->email);
    }

    public function test_it_filters_by_verified_state_and_orders(): void
    {
        $verified = User::factory()->create();
        $unverified = User::factory()->unverified()->create();
        $buyer = User::factory()->create();
        Order::factory()->for($buyer)->create();

        Livewire::test(ListUsers::class)
            ->filterTable('verified', false)
            ->assertCanSeeTableRecords([$unverified])
            ->assertCanNotSeeTableRecords([$verified]);

        Livewire::test(ListUsers::class)
            ->filterTable('has_orders', true)
            ->assertCanSeeTableRecords([$buyer])
            ->assertCanNotSeeTableRecords([$verified]);
    }

    public function test_a_user_can_be_deleted(): void
    {
        $user = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($user));

        $this->assertModelMissing($user);
    }

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($this->admin));

        $this->assertModelExists($this->admin);
    }

    public function test_deleting_a_user_with_orders_deletes_their_orders(): void
    {
        $buyer = User::factory()->create();
        $order = Order::factory()->for($buyer)->create();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($buyer));

        $this->assertModelMissing($buyer);
        $this->assertModelMissing($order);
    }

    public function test_super_admin_can_impersonate_a_customer_and_leave(): void
    {
        $customer = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('impersonate')->table($customer))
            ->assertRedirect(route('products.index'));

        $this->assertAuthenticatedAs($customer);
        $this->assertTrue(Impersonation::isImpersonating());

        Impersonation::leave();

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_super_admins_cannot_be_impersonated(): void
    {
        $otherAdmin = User::factory()->superAdmin()->create();

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('impersonate')->table($otherAdmin));
    }

    public function test_non_super_admins_cannot_impersonate(): void
    {
        $this->assertFalse(User::factory()->create()->canImpersonate());
        $this->assertTrue($this->admin->canImpersonate());
    }
}
