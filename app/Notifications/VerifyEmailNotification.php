<?php

namespace App\Notifications;

use App\Notifications\Channels\EsdmMailChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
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
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verifikasi Alamat Email - '.config('app.name'))
            ->greeting('Halo '.($notifiable->name ?: 'Pengguna').',')
            ->line('Terima kasih telah mendaftar di '.config('app.name').'. Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda.')
            ->action('Verifikasi Email Saya', $url)
            ->line('Jika Anda tidak merasa mendaftar akun di aplikasi ini, tidak ada tindakan lebih lanjut yang diperlukan.');
    }

    public function toEsdmMail(mixed $notifiable): array
    {
        $appName = config('app.name', 'KaGeo');
        $nama = e($notifiable->name ?: 'Pengguna');
        $url = e($this->verificationUrl($notifiable));

        $content = <<<HTML
<div style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
    <div style="background-color: #1e293b; padding: 24px 32px; border-bottom: 4px solid #fed100; text-align: left;">
        <h1 style="color: #ffffff; margin: 0; font-size: 20px; font-weight: 600; letter-spacing: 0.5px;">{$appName}</h1>
    </div>
    
    <div style="padding: 32px; color: #334155; line-height: 1.6;">
        <h2 style="color: #0f172a; margin-top: 0; font-size: 18px; font-weight: 600;">Verifikasi Alamat Email</h2>
        <p style="margin-bottom: 16px; font-size: 15px;">Halo <strong>{$nama}</strong>,</p>
        <p style="margin-bottom: 24px; font-size: 15px;">Terima kasih telah mendaftar di portal <strong>{$appName}</strong>. Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda dan mengaktifkan akun:</p>
        
        <div style="text-align: center; margin: 32px 0;">
            <a href="{$url}" target="_blank" style="background-color: #16a34a; color: #ffffff; padding: 14px 32px; font-size: 15px; font-weight: 600; text-decoration: none; border-radius: 6px; display: inline-block; box-shadow: 0 2px 4px rgba(22, 163, 74, 0.2);">Verifikasi Email Saya</a>
        </div>
        
        <div style="background-color: #f8fafc; border-left: 4px solid #16a34a; padding: 14px 16px; margin-bottom: 24px; border-radius: 0 6px 6px 0;">
            <p style="margin: 0; font-size: 13px; color: #475569;">
                ℹ️ Jika Anda tidak merasa mendaftar akun di portal ini, abaikan email ini.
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
            'subject' => "Verifikasi Alamat Email - {$appName}",
            'content' => $content,
        ];
    }

    protected function verificationUrl(mixed $notifiable): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'uuid' => $notifiable->getRouteKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
}
