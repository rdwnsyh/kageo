<?php

namespace App\Notifications\Channels;

use App\Services\EsdmMailService;
use Illuminate\Notifications\Notification;
use RuntimeException;

/**
 * Channel notifikasi yang mengirim email lewat API Noreply Mail ESDM
 * (bukan SMTP). Dipakai dengan mengembalikan class ini dari Notification::via().
 *
 * Notification wajib punya method toEsdmMail($notifiable) yang mengembalikan
 * array ['subject' => string, 'content' => string].
 */
class EsdmMailChannel
{
  public function __construct(protected EsdmMailService $mailer) {}

  public function send(mixed $notifiable, Notification $notification): void
  {
    if (! method_exists($notification, 'toEsdmMail')) {
      throw new RuntimeException(
        sprintf('%s tidak punya method toEsdmMail().', $notification::class)
      );
    }

    $receiver = $notifiable->routeNotificationFor('esdm_mail', $notification)
      ?: ($notifiable->email ?? null);

    if (empty($receiver)) {
      throw new RuntimeException('Penerima email tidak ditemukan untuk notifikasi ' . $notification::class . '.');
    }

    $payload = $notification->toEsdmMail($notifiable);

    $sent = $this->mailer->send(
      $receiver,
      (string) ($payload['subject'] ?? ''),
      (string) ($payload['content'] ?? '')
    );

    // Sengaja dilempar: pemanggil (mis. halaman lupa password) perlu tahu
    // pengiriman gagal supaya tidak menampilkan pesan sukses yang menyesatkan.
    // Detail kegagalan sudah dicatat di EsdmMailService.
    if (! $sent) {
      throw new RuntimeException('Gagal mengirim email lewat API Noreply Mail ESDM.');
    }
  }
}
