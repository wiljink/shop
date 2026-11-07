<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultiFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_panel_offers_app_and_email_authentication(): void
    {
        $providers = Filament::getPanel('admin')->getMultiFactorAuthenticationProviders();

        $this->assertInstanceOf(AppAuthentication::class, $providers['app']);
        $this->assertInstanceOf(EmailAuthentication::class, $providers['email_code']);
    }

    public function test_app_authentication_secret_and_recovery_codes_are_stored_encrypted(): void
    {
        $user = User::factory()->create();

        $user->saveAppAuthenticationSecret('SECRET');
        $user->saveAppAuthenticationRecoveryCodes(['code-1', 'code-2']);

        $raw = $user->newQuery()->toBase()->where('id', $user->id)->first();

        $this->assertNotSame('SECRET', $raw->app_authentication_secret);
        $this->assertSame('SECRET', $user->fresh()->getAppAuthenticationSecret());
        $this->assertSame(['code-1', 'code-2'], $user->fresh()->getAppAuthenticationRecoveryCodes());
        $this->assertArrayNotHasKey('app_authentication_secret', $user->fresh()->toArray());
    }

    public function test_email_authentication_can_be_toggled(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->hasEmailAuthentication());

        $user->toggleEmailAuthentication(true);

        $this->assertTrue($user->fresh()->hasEmailAuthentication());
    }

    public function test_login_requires_a_challenge_when_multi_factor_is_enabled(): void
    {
        Filament::setCurrentPanel('admin');

        $user = User::factory()->create(['password' => 'password']);
        $user->toggleEmailAuthentication(true);

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'password'])
            ->call('authenticate')
            ->assertNoRedirect();

        $this->assertGuest();
    }

    public function test_login_without_multi_factor_authenticates_immediately(): void
    {
        Filament::setCurrentPanel('admin');

        $user = User::factory()->create(['password' => 'password']);

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }
}
