<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginPage;
use App\Models\Role;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use App\Services\Auth\LoginOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LocalOtpBypassTest extends TestCase
{
    use RefreshDatabase;

    private function internalUser(): User
    {
        Permission::firstOrCreate(['name' => 'view_any_data::koleksi', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Kurator', 'guard_name' => 'web']);
        $role->givePermissionTo('view_any_data::koleksi');

        $user = User::factory()->create(['type' => 'internal']);
        $user->assignRole($role);

        return $user;
    }

    private function simulate(string $env, string $host): void
    {
        $this->app['env'] = $env;
        $this->app->instance('request', Request::create("http://{$host}/login"));
    }

    public function test_otp_dilewati_di_localhost_saat_env_local_tanpa_env_otp(): void
    {
        config(['auth.otp_enabled' => null, 'auth.otp.enabled' => null]);
        Notification::fake();
        $user = $this->internalUser();
        $this->simulate('local', 'localhost');

        Livewire::test(LoginPage::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('save')
            ->assertRedirect(url('/admin'));

        $this->assertAuthenticatedAs($user);
        Notification::assertNotSentTo($user, LoginOtpNotification::class);
    }

    public function test_otp_tetap_wajib_di_luar_localhost_atau_env_local_tanpa_env_otp(): void
    {
        config(['auth.otp_enabled' => null, 'auth.otp.enabled' => null]);
        $this->simulate('local', 'kageo.esdm.go.id');
        $this->assertFalse(LoginOtpService::shouldSkip());

        $this->simulate('production', 'localhost');
        $this->assertFalse(LoginOtpService::shouldSkip());

        $this->simulate('local', '127.0.0.1');
        $this->assertTrue(LoginOtpService::shouldSkip());
    }

    public function test_otp_wajib_saat_otp_enabled_true_meskipun_di_localhost_dan_env_local(): void
    {
        config(['auth.otp_enabled' => true]);
        Notification::fake();
        $user = $this->internalUser();
        $this->simulate('local', 'localhost');

        $this->assertTrue(LoginOtpService::isEnabled());
        $this->assertFalse(LoginOtpService::shouldSkip());

        Livewire::test(LoginPage::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('save')
            ->assertRedirect(route('login.otp'));

        $this->assertGuest();
        Notification::assertSentTo($user, LoginOtpNotification::class);
    }

    public function test_otp_dilewati_saat_otp_enabled_false_meskipun_di_production(): void
    {
        config(['auth.otp_enabled' => false]);
        Notification::fake();
        $user = $this->internalUser();
        $this->simulate('production', 'kageo.esdm.go.id');

        $this->assertFalse(LoginOtpService::isEnabled());
        $this->assertTrue(LoginOtpService::shouldSkip());

        Livewire::test(LoginPage::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('save')
            ->assertRedirect(url('/admin'));

        $this->assertAuthenticatedAs($user);
        Notification::assertNotSentTo($user, LoginOtpNotification::class);
    }

    public function test_otp_mendukung_pengaturan_lewat_mfa_enabled(): void
    {
        config(['auth.otp_enabled' => true]);
        $this->assertTrue(LoginOtpService::isEnabled());
        $this->assertFalse(LoginOtpService::shouldSkip());

        config(['auth.otp_enabled' => false]);
        $this->assertFalse(LoginOtpService::isEnabled());
        $this->assertTrue(LoginOtpService::shouldSkip());
    }
}
