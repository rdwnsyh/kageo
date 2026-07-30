<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client untuk API Noreply Mail ESDM.
 *
 *   POST {base_url}/api/v1/mail/send
 *   Auth   : basic auth (ESDM_MAIL_USERNAME / ESDM_MAIL_PASSWORD)
 *   Body   : { receiver, subject, content }  -- receiver multi email dipisah "; "
 *   Sukses : { "code": 200, "success": true, "message": "..." }
 *   Gagal  : { "code": 401, "error": false, "message": "Client ... is unauthorized." }
 */
class EsdmMailService
{
  protected string $baseUrl;
  protected string $username;
  protected string $password;
  protected int $timeout;
  protected bool $verifySSL;

  public function __construct()
  {
    $this->baseUrl = rtrim((string) config('services.esdm_mail.base_url', ''), '/');
    $this->username = (string) config('services.esdm_mail.username', '');
    $this->password = (string) config('services.esdm_mail.password', '');
    $this->timeout = (int) config('services.esdm_mail.timeout', 15);
    $this->verifySSL = (bool) config('services.esdm_mail.verify_ssl', false);
  }

  /**
   * Kirim email lewat API. Tidak melempar exception — selalu mengembalikan bool
   * supaya pemanggil bisa memilih sendiri cara menangani kegagalan.
   *
   * @param string|array $receiver Satu email, array email, atau string dipisah ";"
   */
  public function send($receiver, string $subject, string $content): bool
  {
    $recipients = $this->normalizeReceiver($receiver);

    if ($recipients === '') {
      Log::warning('ESDM mail: penerima kosong, pengiriman dibatalkan', ['subject' => $subject]);
      return false;
    }

    if ($this->baseUrl === '' || $this->username === '' || $this->password === '') {
      Log::error('ESDM mail: kredensial/base URL belum dikonfigurasi', [
        'base_url_set' => $this->baseUrl !== '',
        'username_set' => $this->username !== '',
        'password_set' => $this->password !== '',
      ]);
      return false;
    }

    try {
      $response = Http::withBasicAuth($this->username, $this->password)
        ->withOptions(['verify' => $this->verifySSL])
        ->timeout($this->timeout)
        ->acceptJson()
        ->asJson()
        ->post($this->baseUrl . '/api/v1/mail/send', [
          'receiver' => $recipients,
          'subject' => $subject,
          'content' => $content,
        ]);
    } catch (\Throwable $e) {
      Log::error('ESDM mail: request gagal', [
        'receiver' => $recipients,
        'subject' => $subject,
        'error' => $e->getMessage(),
      ]);
      return false;
    }

    $body = $response->json();
    $body = is_array($body) ? $body : [];

    // PENTING: gateway bisa membalas HTTP 200 padahal gagal (mis. IP belum
    // di-whitelist -> body {"message":"IP not allowed: ...","status":{"code":403}}),
    // jadi status HTTP saja tidak cukup. Sukses hanya kalau API menyatakannya
    // eksplisit lewat "success": true atau "code": 200.
    $succeeded = $response->successful()
      && (($body['success'] ?? null) === true || ($body['code'] ?? null) === 200);

    if (! $succeeded) {
      Log::error('ESDM mail: pengiriman ditolak API', [
        'receiver' => $recipients,
        'subject' => $subject,
        'http_status' => $response->status(),
        // "code" untuk format terdokumentasi, "status.code" untuk error gateway.
        'api_code' => $body['code'] ?? $body['status']['code'] ?? null,
        'message' => $body['message'] ?? $response->body(),
      ]);
      return false;
    }

    Log::info('ESDM mail: email diserahkan ke API', [
      'receiver' => $recipients,
      'subject' => $subject,
      'message' => $body['message'] ?? null,
    ]);

    return true;
  }

  /**
   * Rapikan penerima menjadi format yang diminta API: "a@x.id; b@y.id".
   */
  protected function normalizeReceiver($receiver): string
  {
    $list = is_array($receiver) ? $receiver : explode(';', (string) $receiver);

    $list = array_filter(array_map('trim', $list), fn($email) => $email !== '');

    return implode('; ', array_unique($list));
  }
}
