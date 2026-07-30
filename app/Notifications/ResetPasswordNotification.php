<?php

namespace App\Notifications;

use App\Notifications\Channels\EsdmMailChannel;
use Illuminate\Notifications\Notification;

/**
 * Email reset password, dikirim lewat API Noreply Mail ESDM (bukan SMTP).
 *
 * Menggantikan Illuminate\Auth\Notifications\ResetPassword — lihat
 * App\Models\User::sendPasswordResetNotification().
 *
 * Catatan: notifikasi ini TIDAK di-queue supaya URL reset dibangun di dalam
 * request web, tempat ForceBasePath sudah menyetel root URL (termasuk subpath
 * /kageo). Di console/queue, url() jatuh ke APP_URL yang tanpa subpath.
 */
class ResetPasswordNotification extends Notification
{
  public function __construct(public string $token) {}

  /**
   * @return array<int, class-string>
   */
  public function via(mixed $notifiable): array
  {
    return [EsdmMailChannel::class];
  }

  /**
   * @return array{subject: string, content: string}
   */
  public function toEsdmMail(mixed $notifiable): array
  {
    $appName = config('app.name');
    $nama = $notifiable->name ?: 'Pengguna';
    $url = $this->resetUrl($notifiable);
    $berlaku = $this->expireInMinutes();

    $content = implode("\n\n", [
      "Halo {$nama},",
      "Kami menerima permintaan reset password untuk akun Anda di {$appName}.",
      "Buka tautan berikut untuk membuat password baru:",
      $url,
      "Tautan ini berlaku {$berlaku} menit. Jika Anda tidak meminta reset password, abaikan email ini dan password Anda tetap aman.",
      "Email ini dikirim otomatis, mohon tidak membalas.",
    ]);

    return [
      'subject' => "Reset Password {$appName}",
      'content' => $content,
    ];
  }

  protected function resetUrl(mixed $notifiable): string
  {
    // Sengaja route() ABSOLUT, bukan url(route(..., false)) seperti notifikasi
    // bawaan Laravel: pada deploy subpath, forced root URL sudah memuat
    // "/kageo", sedangkan bentuk relatif hanya membuang scheme+host sehingga
    // prefix ikut terbawa lalu url() menambahkannya lagi -> "/kageo/kageo/...".
    return route('password.reset', [
      'token' => $this->token,
      'email' => $notifiable->getEmailForPasswordReset(),
    ]);
  }

  protected function expireInMinutes(): int
  {
    $broker = config('auth.defaults.passwords');

    return (int) config("auth.passwords.{$broker}.expire", 60);
  }
}
