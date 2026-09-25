<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login as FilamentLogin;
use App\Livewire\Auth\LoginOtpPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Auth\RegisterPage;
use App\Models\Role;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use App\Notifications\VerifyEmailNotification;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ExternalUserAuthTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'password';

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Role::firstOrCreate(['name' => 'Pengunjung', 'guard_name' => 'web']);
    }

    private function externalUser(bool $verified = true): User
    {
        $user = User::factory()->create([
            'type' => 'eksternal',
            'email_verified_at' => $verified ? now() : null,
        ]);
        $user->assignRole('Pengunjung');

        return $user;
    }

    private function loginAndGetOtp(User $user): string
    {
        Livewire::test(LoginPage::class)
            ->set('email', $user->email)
            ->set('password', self::PASSWORD)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('login.otp'));

        $code = null;
        Notification::assertSentTo($user, LoginOtpNotification::class, function (LoginOtpNotification $n) use (&$code) {
            $code = $n->code;

            return true;
        });

        return $code;
    }

    public function test_registrasi_mengirim_email_verifikasi_dan_akun_belum_aktif(): void
    {
        Http::fake(); // cek password bocor (uncompromised)

        Livewire::test(RegisterPage::class)
            ->set('name', 'Budi')
            ->set('email', 'budi@example.com')
            ->set('password', 'Sangat-Rahasia-123!')
            ->set('g_recaptcha_response', 'token')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        $user = User::where('email', 'budi@example.com')->firstOrFail();

        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_klik_tautan_verifikasi_langsung_mengaktifkan_akun(): void
    {
        $user = $this->externalUser(verified: false);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'uuid' => $user->uuid,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertRedirect(route('login'))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertTrue($user->fresh()->hasRole('Peminjam'));
        $this->assertFalse($user->fresh()->hasRole('Pengunjung'));
    }

    public function test_verifikasi_tidak_mengubah_role_selain_pengunjung(): void
    {
        $role = Role::firstOrCreate(['name' => 'Data Entry', 'guard_name' => 'web']);
        $user = User::factory()->unverified()->create(['type' => 'eksternal']);
        $user->assignRole($role);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'uuid' => $user->uuid,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertSessionHas('success');
        $this->assertSame(['Data Entry'], $user->fresh()->getRoleNames());
    }

    public function test_tautan_verifikasi_valid_di_deployment_subpath(): void
    {
        $user = $this->externalUser(verified: false);

        // Kondisi produksi /kageo: URL ditandatangani dengan root ber-prefix,
        // sedangkan request yang sampai ke router prefix-nya sudah di-strip.
        $root = rtrim(config('app.url'), '/');
        URL::forceRootUrl($root.'/kageo');

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'uuid' => $user->uuid,
            'hash' => sha1($user->email),
        ]);
        $this->assertStringContainsString('/kageo/email/verify/', $url);

        $this->get(str_replace($root.'/kageo', $root, $url))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_tautan_verifikasi_yang_diubah_ditolak(): void
    {
        $user = $this->externalUser(verified: false);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'uuid' => $user->uuid,
            'hash' => sha1($user->email),
        ]);

        $this->get($url.'x')->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertTrue($user->fresh()->hasRole('Pengunjung'));
    }

    public function test_user_eksternal_belum_verifikasi_tidak_bisa_login(): void
    {
        $user = $this->externalUser(verified: false);

        Livewire::test(LoginPage::class)
            ->set('email', $user->email)
            ->set('password', self::PASSWORD)
            ->call('save')
            ->assertHasErrors('email')
            ->assertSet('needsEmailVerification', true)
            ->call('resendVerification');

        $this->assertGuest();
        Notification::assertSentTo($user, VerifyEmailNotification::class);
        Notification::assertNotSentTo($user, LoginOtpNotification::class);
    }

    public function test_password_benar_belum_login_sampai_otp_benar(): void
    {
        $user = $this->externalUser();
        $code = $this->loginAndGetOtp($user);

        $this->assertGuest();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $wrong = $code === '000000' ? '111111' : '000000';

        Livewire::test(LoginOtpPage::class)
            ->set('code', $wrong)
            ->call('verify')
            ->assertHasErrors('code');

        $this->assertGuest();

        Livewire::test(LoginOtpPage::class)
            ->set('code', $code)
            ->call('verify')
            ->assertRedirect(url('/'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_otp_terkunci_setelah_lima_kali_salah(): void
    {
        $user = $this->externalUser();
        $code = $this->loginAndGetOtp($user);
        $wrong = $code === '000000' ? '111111' : '000000';

        $page = Livewire::test(LoginOtpPage::class);
        foreach (range(1, 5) as $_) {
            $page->set('code', $wrong)->call('verify');
        }

        $page->set('code', $code)->call('verify')->assertHasErrors('code');
        $this->assertGuest();
    }

    public function test_halaman_otp_tanpa_login_dialihkan(): void
    {
        $this->get(route('login.otp'))->assertRedirect(route('login'));
    }

    public function test_user_internal_juga_wajib_otp(): void
    {
        Permission::firstOrCreate(['name' => 'view_any_data::koleksi', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Auditor', 'guard_name' => 'web']);
        $role->givePermissionTo('view_any_data::koleksi');

        // Akun internal dibuat Admin, tidak lewat tautan verifikasi email.
        $user = User::factory()->create(['type' => 'internal', 'email_verified_at' => null]);
        $user->assignRole($role);

        $code = $this->loginAndGetOtp($user);
        $this->assertGuest();

        Livewire::test(LoginOtpPage::class)
            ->set('code', $code)
            ->call('verify')
            ->assertRedirect(url('/admin'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_admin_filament_untuk_user_internal_wajib_otp(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Permission::firstOrCreate(['name' => 'view_any_data::koleksi', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Auditor', 'guard_name' => 'web']);
        $role->givePermissionTo('view_any_data::koleksi');

        $user = User::factory()->create(['type' => 'internal']);
        $user->assignRole($role);

        Livewire::test(FilamentLogin::class)
            ->fillForm(['email' => $user->email, 'password' => self::PASSWORD])
            ->call('authenticate')
            ->assertRedirect(route('login.otp'));

        $this->assertGuest();
        Notification::assertSentTo($user, LoginOtpNotification::class);
    }

    public function test_login_admin_filament_untuk_user_eksternal_wajib_otp(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Permission::firstOrCreate(['name' => 'view_any_data::koleksi', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Data Entry', 'guard_name' => 'web']);
        $role->givePermissionTo('view_any_data::koleksi');

        $user = User::factory()->create(['type' => 'eksternal']);
        $user->assignRole($role);

        Livewire::test(FilamentLogin::class)
            ->fillForm(['email' => $user->email, 'password' => self::PASSWORD])
            ->call('authenticate')
            ->assertRedirect(route('login.otp'));

        $this->assertGuest();
        Notification::assertSentTo($user, LoginOtpNotification::class);
    }
}
