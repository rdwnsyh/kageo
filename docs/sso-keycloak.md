# SSO I AM ESDM (Keycloak / OIDC)

Dokumen ini merangkum integrasi SSO KaGeo setelah pindah dari **CAS** ke
**Keycloak / OpenID Connect**, mengikuti *Panduan Integrasi I AM ESDM — Client
Developer Guide* dari Tim IAM (PDF ada di folder `docs/`).

## Ringkasan perubahan

| Sebelum (CAS)                                | Sesudah (Keycloak / OIDC)                       |
|----------------------------------------------|-------------------------------------------------|
| `subfission/cas` + `apereo/phpcas`           | `jumbojett/openid-connect-php`                   |
| `config/cas.php`                             | `config/keycloak.php`                            |
| Ticket + `serviceValidate` (XML)             | Authorization Code + PKCE (S256), token JSON     |
| Atribut LDAP (`sn`, `cn`, `mail`, …)         | Klaim OIDC + atribut kustom ESDM (`nip`, `nik`, …) |
| Single Logout hanya front-channel            | Front-channel **dan** back-channel logout        |
| Tidak ada sinkronisasi sesi                  | Active session checking via refresh token        |

## Endpoint aplikasi

| Route                              | Nama                     | Fungsi |
|------------------------------------|--------------------------|--------|
| `GET /login/sso`                   | `login.sso`              | Redirect ke authorization endpoint Keycloak |
| `GET /auth/callback`               | `sso.callback`           | Tukar `code` jadi token, buat sesi lokal |
| `GET\|POST /logout/sso`            | `sso.logout`             | Front-channel logout |
| `POST /auth/backchannel-logout`    | `sso.backchannel-logout` | Webhook logout dari Keycloak (tanpa CSRF) |

> Aplikasi dideploy di subpath `/kageo` (`APP_BASE_PATH`). URL lengkap yang harus
> didaftarkan ke Admin IAM karena itu memakai prefix tersebut, mis.
> `https://kageo.esdm.go.id/kageo/auth/callback`.

## Data yang perlu dikirim ke Tim Admin IAM (tiket JIRA)

```
Nama Aplikasi                   : KaGeo
Root URL                        : https://kageo.esdm.go.id/kageo
Home URL                        : /kageo/admin
Valid Redirect URIs             : https://kageo.esdm.go.id/kageo/auth/callback
Valid Post Logout Redirect URIs : https://kageo.esdm.go.id/kageo/login
Backchannel Logout URL          : https://kageo.esdm.go.id/kageo/auth/backchannel-logout
```

Balasannya berupa `KEYCLOAK_ISSUER`, `KEYCLOAK_CLIENT_ID`, dan
`KEYCLOAK_CLIENT_SECRET`.

Kalau atribut kustom (`nip`, `nik`, `jabatan`, `kode_org`, …) selalu `null`,
berarti *Client Scopes / Attribute Mappers* untuk client ini belum dipetakan —
mintakan ke Tim Admin IAM.

## Variabel `.env`

```dotenv
KEYCLOAK_ISSUER=https://ngembangin.esdm.go.id/realms/dev   # prod: https://iam.esdm.go.id/realms/<realm>
KEYCLOAK_CLIENT_ID=
KEYCLOAK_CLIENT_SECRET=

# Kosongkan = dihitung dari route(), otomatis ikut host + APP_BASE_PATH.
KEYCLOAK_REDIRECT_URI=
KEYCLOAK_POST_LOGOUT_REDIRECT_URI=

KEYCLOAK_SESSION_CHECK_INTERVAL=5400   # detik; 5400 = 1,5 jam
KEYCLOAK_SCOPES=profile,email
KEYCLOAK_REDIRECT_AFTER_LOGIN=/admin    # tanpa prefix /kageo (ditambah otomatis)
KEYCLOAK_VERIFY_SSL=true               # JANGAN dimatikan di production
KEYCLOAK_RESPONSE_MODE=fragment        # lihat catatan WAF di bawah; 'query' = standar
```

Selama `KEYCLOAK_ISSUER`/`CLIENT_ID`/`CLIENT_SECRET` masih kosong, panel admin
tidak memaksa SSO dan tetap menerima login email/password.

### Sesi

Panduan IAM menyarankan `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, dan
`SESSION_LIFETIME` disetarakan dengan *SSO Session Max* di Keycloak. Cache dipakai
untuk memetakan `sid` Keycloak ke session id Laravel — pakai store yang persisten
dan dibagi antar proses (jangan `array`).

## Alur

1. **Login** — `/login/sso` membangun authorization request (PKCE S256) dan
   me-redirect ke Keycloak.
2. **Callback** — `/auth/callback` menukar `code` dengan token
   (server-to-server), memverifikasi signature ID Token, lalu login user lokal.
   Klaim `sid` disimpan sebagai `keycloak_session_sid_{sid}` → session id Laravel.
3. **Active session checking** — `CheckKeycloakSession` menukar `refresh_token`
   tiap `KEYCLOAK_SESSION_CHECK_INTERVAL`. Berhasil = idle timer Keycloak
   ter-reset; ditolak = sesi lokal dibersihkan.
4. **Front-channel logout** — sesi lokal dihancurkan, browser diarahkan ke
   end-session endpoint dengan `id_token_hint` + `post_logout_redirect_uri`.
5. **Back-channel logout** — Keycloak menembak webhook dengan *Logout Token*;
   signature diverifikasi, `sid`-nya dipetakan balik ke session id Laravel, dan
   hanya sesi itu yang dihancurkan.

## Pencocokan akun (tidak ada auto-create)

Berbeda dari contoh di panduan yang memakai `updateOrCreate`, KaGeo **tidak**
membuat user baru dari SSO — hak akses diberikan manual oleh Administrator.
Urutan pencarian user di `SSOController::findUser()`:

1. `users.keycloak_id` = klaim `sub`
2. `users.nip` = klaim kustom `nip`
3. `users.email` = `email`/`preferred_username`, dengan `type = internal`

Kalau tidak ketemu, user dikembalikan ke `/login` dengan pesan "Akun Anda belum
terdaftar". Saat ketemu, `keycloak_id` dan `nip` di-backfill.

## Catatan implementasi

- `App\Services\Keycloak\KeycloakOidcClient` men-subclass Jumbojett karena dua
  hal: (1) state/nonce/PKCE verifier disimpan di **session Laravel**, bukan
  `$_SESSION` native — Laravel tidak pernah memanggil `session_start()`;
  (2) `redirect()` melempar `OidcRedirectRequired` alih-alih `exit`, supaya
  response tetap melewati middleware dan session ikut tersimpan. Tanpa (2),
  callback selalu gagal dengan *"Unable to determine state"*.
- **WAF perimeter ESDM menolak URL internal di parameter.** Request ke
  `ngembangin.esdm.go.id` (baik GET `/auth` maupun POST `/token`) dibalas HTML
  403 *"Request Rejected"* kalau ada parameter yang memuat URL ke `*.esdm.go.id`
  atau ke IP literal seperti `127.0.0.1` — aturan anti-SSRF pada isi parameter,
  bukan pada IP asal, jadi menyambung VPN tidak mengubah apa pun. Yang lolos:
  `localhost` dan domain luar. Jadi untuk pengujian dari luar jaringan ESDM,
  akses aplikasi lewat `http://localhost:PORT/kageo/...`, **jangan**
  `http://127.0.0.1:PORT/...`, karena `redirect_uri` diturunkan dari host request.
  Respons mentah gateway ikut dicatat di log (`SSO: autentikasi gagal` →
  `last_response`) supaya kasus ini mudah dikenali.

- **WAF menahan callback yang query-nya berisi `https://`.** Keycloak selalu
  menambahkan `iss=https://<issuer>` ke URL callback (RFC 9207). WAF di depan
  `ngembangin.esdm.go.id` menahan request ke `/kageo/*` yang parameternya memuat
  `https://` selama ±4–5 menit (tidak konsisten; kadang lolos), sehingga login
  menggantung, nginx mencatat 499, dan code sudah kedaluwarsa (*"Code not
  valid"*) saat akhirnya tiba. Karena itu KaGeo meminta
  **`response_mode=fragment`** (`KEYCLOAK_RESPONSE_MODE`, default `fragment`):
  hasil login dikirim di `#...` yang tidak pernah sampai ke server, lalu halaman
  jembatan `resources/views/auth/sso-callback.blade.php` memindahkannya ke query
  string **tanpa `iss`**. Issuer tetap diverifikasi dari ID Token. Isi
  `KEYCLOAK_RESPONSE_MODE=query` untuk kembali ke perilaku standar bila WAF sudah
  diperbaiki. Uji perilaku WAF dengan `scripts/tes-waf-sso.sh`.

## Menyiapkan pengujian dari mesin lokal

Selain syarat WAF di atas, `redirect_uri` lokal juga harus **didaftarkan** di
client `kageo` realm `dev` — kalau belum, Keycloak membalas *"Invalid parameter:
redirect_uri"*. Mintakan ke Tim Admin IAM:

```
Valid Redirect URIs (tambahan, khusus development):
  http://localhost:8000/kageo/auth/callback
Valid Post Logout Redirect URIs (tambahan):
  http://localhost:8000/kageo/login
```

Lalu jalankan `php artisan serve` dan buka `http://localhost:8000/kageo/login/sso`.
Kalau perlu memaksa nilai tertentu, isi `KEYCLOAK_REDIRECT_URI` di `.env`.

## Pengujian

- **Front-channel**: klik logout di aplikasi → mendarat kembali di `/kageo/login`.
- **Back-channel**: login di KaGeo dan di Account Console
  (`https://ngembangin.esdm.go.id/realms/dev/account/`) memakai akun yang sama,
  lalu logout dari Account Console. Cek `storage/logs/laravel.log` memuat
  `SUKSES BACK-CHANNEL: Sesi lokal ... dihancurkan.`, dan refresh tab KaGeo
  harus melempar ke halaman login.
- **Active session checking**: biarkan tab menganggur melewati interval, lalu
  klik menu — user tidak boleh ter-logout mendadak.
