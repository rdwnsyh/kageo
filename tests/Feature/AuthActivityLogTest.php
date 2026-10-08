<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginOtpPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Auth\RegisterPage;
use App\Models\Role;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AuthActivityLogTest extends TestCase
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

    public function test_login_form_mencatat_login_terakhir_dan_activity_log(): void
    {
        Notification::fake();
        $user = $this->internalUser();
        $this->assertNull($user->last_login_at);

        Livewire::test(LoginPage::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('save')
            ->assertRedirect(route('login.otp'));

        $code = null;
        Notification::assertSentTo($user, LoginOtpNotification::class, function (LoginOtpNotification $n) use (&$code) {
            $code = $n->code;

            return true;
        });

        Livewire::test(LoginOtpPage::class)
            ->set('code', $code)
            ->call('verify')
            ->assertRedirect(url('/admin'));

        $this->assertNotNull($user->fresh()->last_login_at);

        $activity = Activity::where('log_name', 'auth')->where('event', 'login')->sole();
        $this->assertTrue($activity->causer->is($user));
        $this->assertSame('Login via email & password', $activity->description);
    }

    public function test_logout_tercatat_di_activity_log(): void
    {
        $user = $this->internalUser();

        Auth::login($user);
        Auth::logout();

        $activity = Activity::where('log_name', 'auth')->where('event', 'logout')->sole();
        $this->assertTrue($activity->causer->is($user));
    }

    public function test_update_login_terakhir_tidak_membuat_log_updated_user(): void
    {
        $user = $this->internalUser();
        Activity::query()->delete();

        Auth::login($user);

        $this->assertSame(['login'], Activity::pluck('event')->all());
    }

    public function test_register_mencatat_activity_log(): void
    {
        Notification::fake();
        Http::fake();
        Role::firstOrCreate(['name' => 'Pengunjung', 'guard_name' => 'web']);

        Livewire::test(RegisterPage::class)
            ->set('name', 'Pendaftar Baru')
            ->set('email', 'baru@example.com')
            ->set('password', 'Sangat-Rahasia-123!')
            ->set('g_recaptcha_response', 'token')
            ->call('save')
            ->assertRedirect(route('login'));

        $user = User::where('email', 'baru@example.com')->sole();

        $activity = Activity::where('log_name', 'auth')->where('event', 'register')->sole();
        $this->assertTrue($activity->causer->is($user));
        $this->assertTrue($activity->subject->is($user));
        $this->assertSame('Registrasi akun baru', $activity->description);
    }
}
