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

    public function test_otp_dilewati_di_localhost_saat_env_local(): void
    {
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

    public function test_otp_tetap_wajib_di_luar_localhost_atau_env_local(): void
    {
        $this->simulate('local', 'kageo.esdm.go.id');
        $this->assertFalse(LoginOtpService::shouldSkip());

        $this->simulate('production', 'localhost');
        $this->assertFalse(LoginOtpService::shouldSkip());

        $this->simulate('local', '127.0.0.1');
        $this->assertTrue(LoginOtpService::shouldSkip());
    }
}
