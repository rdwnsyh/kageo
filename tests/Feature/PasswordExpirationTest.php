<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class PasswordExpirationTest extends TestCase
{
  use RefreshDatabase;

  /** @test */
  public function password_expiration_redirects_to_change_page()
  {
    // Buat user dengan password yang expired (4 bulan lalu)
    $user = User::factory()->create([
      'password_changed_at' => Carbon::now()->subMonths(4)
    ]);

    // Coba akses dashboard
    $response = $this->actingAs($user)->get('/dashboard');

    // Pastikan diarahkan ke halaman ganti password
    $response->assertRedirect(route('password.expired.show'));
  }

  /** @test */
  public function user_can_update_expired_password()
  {
    // Buat user dengan password yang expired
    $user = User::factory()->create([
      'password_changed_at' => Carbon::now()->subMonths(4)
    ]);

    // Coba update password
    $response = $this->actingAs($user)->post(route('password.expired.update'), [
      'current_password' => 'password',
      'password' => 'NewPassword123!@#',
      'password_confirmation' => 'NewPassword123!@#'
    ]);

    // Pastikan password berhasil diupdate
    $this->assertTrue(Hash::check('NewPassword123!@#', $user->fresh()->password));
    $this->assertNotNull($user->fresh()->password_changed_at);
  }
}
