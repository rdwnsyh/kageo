<?php

namespace App\Notifications;

use App\Notifications\Channels\EsdmMailChannel;
use Illuminate\Notifications\Notification;

/**
 * Email reset password, dikirim lewat API Noreply Mail ESDM (bukan SMTP).
 *
 * Menggantikan Illuminate\Auth\Notifications\ResetPassword — lihat
 * App\Models\User::sendPasswordResetNotification().
 */
class ResetPasswordNotification extends Notification
{
  public function __construct(public string $token) {}

  /**
   * @return array<int, class-string>
   */
  public function via(mixed $notifiable): array
  {
    $esdmUrl = config('services.esdm_mail.base_url', '');
    $esdmUser = config('services.esdm_mail.username', '');

    if ($esdmUrl !== '' && $esdmUser !== '') {
      return [EsdmMailChannel::class];
    }

    return ['mail'];
  }

  /**
   * Fallback: Laravel standard mail (untuk lingkungan lokal / SMTP).
   */
  public function toMail(mixed $notifiable): \Illuminate\Notifications\Messages\MailMessage
  {
    $url = $this->resetUrl($notifiable);
    $berlaku = $this->expireInMinutes();

    return (new \Illuminate\Notifications\Messages\MailMessage)
      ->subject('Reset Password ' . config('app.name'))
      ->greeting('Halo ' . ($notifiable->name ?: 'Pengguna') . ',')
      ->line('Kami menerima permintaan reset password untuk akun Anda di ' . config('app.name') . '.')
      ->action('Reset Password Saya', $url)
      ->line("Tautan ini berlaku selama {$berlaku} menit.")
      ->line('Jika Anda tidak meminta reset password, abaikan email ini dan password Anda tetap aman.');
  }

  /**
   * @return array{subject: string, content: string}
   */
  public function toEsdmMail(mixed $notifiable): array
  {
    $appName = config('app.name', 'KaGeo');
    $nama = e($notifiable->name ?: 'Pengguna');
    $url = e($this->resetUrl($notifiable));
    $berlaku = $this->expireInMinutes();

    $content = <<<HTML
<div style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
    <div style="background-color: #1e293b; padding: 24px 32px; border-bottom: 4px solid #fed100; text-align: left;">
        <h1 style="color: #ffffff; margin: 0; font-size: 20px; font-weight: 600; letter-spacing: 0.5px;">{$appName}</h1>
    </div>
    
    <div style="padding: 32px; color: #334155; line-height: 1.6;">
        <h2 style="color: #0f172a; margin-top: 0; font-size: 18px; font-weight: 600;">Permintaan Reset Password</h2>
        <p style="margin-bottom: 16px; font-size: 15px;">Halo <strong>{$nama}</strong>,</p>
        <p style="margin-bottom: 24px; font-size: 15px;">Kami menerima permintaan untuk mereset password akun Anda di <strong>{$appName}</strong>. Silakan klik tombol di bawah ini untuk membuat password baru:</p>
        
        <div style="text-align: center; margin: 32px 0;">
            <a href="{$url}" target="_blank" style="background-color: #2563eb; color: #ffffff; padding: 14px 32px; font-size: 15px; font-weight: 600; text-decoration: none; border-radius: 6px; display: inline-block; box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);">Reset Password Saya</a>
        </div>
        
        <div style="background-color: #f8fafc; border-left: 4px solid #3b82f6; padding: 14px 16px; margin-bottom: 24px; border-radius: 0 6px 6px 0;">
            <p style="margin: 0; font-size: 13px; color: #475569;">
                ⏱️ Tautan ini berlaku selama <strong>{$berlaku} menit</strong>. Jika Anda tidak meminta reset password, abaikan email ini dan password Anda tetap aman.
            </p>
        </div>
        
        <div style="font-size: 12px; color: #64748b; margin-top: 24px; padding-top: 16px; border-top: 1px dashed #e2e8f0; word-break: break-all;">
            <p style="margin-bottom: 6px;">Jika tombol di atas tidak dapat diklik, salin dan tempel URL berikut ke peramban web Anda:</p>
            <a href="{$url}" style="color: #2563eb; text-decoration: underline;">{$url}</a>
        </div>
    </div>
    
    <div style="background-color: #f1f5f9; padding: 16px 32px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0;">
        <p style="margin: 0;">Email ini dikirim secara otomatis oleh Sistem {$appName}, mohon tidak membalas email ini.</p>
    </div>
</div>
HTML;

    return [
      'subject' => "Reset Password {$appName}",
      'content' => $content,
    ];
  }

  protected function resetUrl(mixed $notifiable): string
  {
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
