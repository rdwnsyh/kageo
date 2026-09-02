<?php

namespace App\Notifications;

use App\Notifications\Channels\EsdmMailChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    public function via(mixed $notifiable): array
    {
        return [EsdmMailChannel::class];
    }

    public function toEsdmMail(mixed $notifiable): array
    {
        $appName = config('app.name');
        $nama = $notifiable->name ?: 'Pengguna';
        $url = $this->verificationUrl($notifiable);

        $content = implode("\n\n", [
            "Halo {$nama},",
            "Terima kasih telah mendaftar di {$appName}.",
            "Silakan klik tautan di bawah ini untuk memverifikasi alamat email Anda:",
            $url,
            "Jika Anda tidak merasa mendaftar di {$appName}, abaikan email ini.",
            "Email ini dikirim otomatis, mohon tidak membalas.",
        ]);

        return [
            'subject' => "Verifikasi Alamat Email - {$appName}",
            'content' => $content,
        ];
    }

    protected function verificationUrl(mixed $notifiable): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes((int) Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
}
