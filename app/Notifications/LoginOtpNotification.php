<?php

namespace App\Notifications;

use App\Notifications\Channels\EsdmMailChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Kode OTP 6 digit untuk langkah kedua login user eksternal,
 * dikirim lewat API Noreply Mail ESDM (bukan SMTP).
 */
class LoginOtpNotification extends Notification
{
    public function __construct(
        public string $code,
        public int $expiresInMinutes,
    ) {}

    public function via(mixed $notifiable): array
    {
        $esdmUrl = config('services.esdm_mail.base_url', '');
        $esdmUser = config('services.esdm_mail.username', '');

        if ($esdmUrl !== '' && $esdmUser !== '') {
            return [EsdmMailChannel::class];
        }

        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP Login - '.config('app.name'))
            ->greeting('Halo '.($notifiable->name ?: 'Pengguna').',')
            ->line('Gunakan kode berikut untuk menyelesaikan login Anda:')
            ->line("**{$this->code}**")
            ->line("Kode berlaku {$this->expiresInMinutes} menit dan hanya dapat dipakai satu kali.")
            ->line('Jika Anda tidak sedang login, abaikan email ini dan segera ganti password akun Anda.');
    }

    public function toEsdmMail(mixed $notifiable): array
    {
        $appName = e(config('app.name', 'KaGeo'));
        $nama = e($notifiable->name ?: 'Pengguna');
        $code = e($this->code);
        $menit = $this->expiresInMinutes;

        $content = <<<HTML
<div style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
    <div style="background-color: #1e293b; padding: 24px 32px; border-bottom: 4px solid #fed100; text-align: left;">
        <h1 style="color: #ffffff; margin: 0; font-size: 20px; font-weight: 600; letter-spacing: 0.5px;">{$appName}</h1>
    </div>

    <div style="padding: 32px; color: #334155; line-height: 1.6;">
        <h2 style="color: #0f172a; margin-top: 0; font-size: 18px; font-weight: 600;">Kode OTP Login</h2>
        <p style="margin-bottom: 16px; font-size: 15px;">Halo <strong>{$nama}</strong>,</p>
        <p style="margin-bottom: 24px; font-size: 15px;">Gunakan kode berikut untuk menyelesaikan login Anda di portal <strong>{$appName}</strong>:</p>

        <div style="text-align: center; margin: 32px 0;">
            <span style="display: inline-block; background-color: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px 28px; font-size: 32px; font-weight: 700; letter-spacing: 10px; color: #0f172a; font-family: 'Courier New', Courier, monospace;">{$code}</span>
        </div>

        <p style="margin-bottom: 24px; font-size: 14px; text-align: center; color: #475569;">Kode berlaku <strong>{$menit} menit</strong> dan hanya dapat dipakai satu kali.</p>

        <div style="background-color: #fef2f2; border-left: 4px solid #dc2626; padding: 14px 16px; margin-bottom: 8px; border-radius: 0 6px 6px 0;">
            <p style="margin: 0; font-size: 13px; color: #7f1d1d;">
                ⚠️ Jangan berikan kode ini kepada siapa pun. Jika Anda tidak sedang login, abaikan email ini dan segera ganti password akun Anda.
            </p>
        </div>
    </div>

    <div style="background-color: #f1f5f9; padding: 16px 32px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0;">
        <p style="margin: 0;">Email ini dikirim secara otomatis oleh Sistem {$appName}, mohon tidak membalas email ini.</p>
    </div>
</div>
HTML;

        return [
            'subject' => "Kode OTP Login - {$appName}",
            'content' => $content,
        ];
    }
}
