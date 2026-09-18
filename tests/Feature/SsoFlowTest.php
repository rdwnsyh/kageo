<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\SSOController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SsoFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'keycloak.issuer' => 'https://sso.test/realms/dev',
            'keycloak.client_id' => 'kageo',
            'keycloak.client_secret' => 'secret',
        ]);

        // Diawali "login" supaya dilewati FrontendAccessControl.
        Route::middleware('web')->get('/login-sso-probe', fn () => 'ok');
    }

    private function internalUser(): User
    {
        return User::factory()->create(['type' => 'internal']);
    }

    private function ssoSession(): array
    {
        return [
            'login_via_sso' => true,
            'keycloak_refresh_token' => 'refresh-lama',
            'last_session_check' => 0,
        ];
    }

    public function test_callback_basi_tanpa_state_di_session_tidak_menukar_code(): void
    {
        $this->get(route('sso.callback', ['code' => 'code-lama', 'state' => 'state-lama']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('warning');
    }

    public function test_callback_dengan_state_berbeda_tidak_menukar_code(): void
    {
        $this->withSession(['openid_connect_state' => 'state-aktif'])
            ->get(route('sso.callback', ['code' => 'code-lama', 'state' => 'state-lama']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('warning');
    }

    public function test_callback_basi_saat_sudah_login_diarahkan_ke_tujuan_login(): void
    {
        $this->actingAs($this->internalUser())
            ->get(route('sso.callback', ['code' => 'code-lama', 'state' => 'state-lama']))
            ->assertRedirect(SSOController::redirectAfterLoginUrl());
    }

    private function cacheDiscovery(): void
    {
        // Host sso.test tidak bisa di-resolve: kalau discovery tidak diambil
        // dari cache, curl gagal dan login berakhir di halaman login.
        Cache::put('keycloak_discovery_'.md5('https://sso.test/realms/dev'), json_encode([
            'issuer' => 'https://sso.test/realms/dev',
            'authorization_endpoint' => 'https://sso.test/realms/dev/protocol/openid-connect/auth',
        ]), 60);
    }

    private function authorizationQuery(): array
    {
        $response = $this->get(route('login.sso'));
        $response->assertRedirect();

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://sso.test/realms/dev/protocol/openid-connect/auth?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        return $query;
    }

    public function test_login_sso_memakai_discovery_dari_cache(): void
    {
        $this->cacheDiscovery();

        $this->assertSame('kageo', $this->authorizationQuery()['client_id']);
    }

    public function test_login_sso_meminta_response_mode_fragment(): void
    {
        $this->cacheDiscovery();

        $this->assertSame('fragment', $this->authorizationQuery()['response_mode'] ?? null);
    }

    public function test_response_mode_query_tidak_mengirim_parameter_response_mode(): void
    {
        config(['keycloak.response_mode' => 'query']);
        $this->cacheDiscovery();

        $this->assertArrayNotHasKey('response_mode', $this->authorizationQuery());
    }

    public function test_callback_tanpa_query_mengirim_halaman_jembatan_fragment(): void
    {
        $this->get(route('sso.callback'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee("params.delete('iss')", false)
            ->assertSee(json_encode(route('login.sso')), false);
    }

    public function test_refresh_invalid_grant_membersihkan_sesi_lokal(): void
    {
        Http::fake(['*' => Http::response([
            'error' => 'invalid_grant',
            'error_description' => 'Session not active',
        ], 400)]);

        $this->actingAs($this->internalUser())
            ->withSession($this->ssoSession())
            ->get('/login-sso-probe')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_refresh_gagal_karena_server_error_tidak_melogout_user(): void
    {
        Http::fake(['*' => Http::response('Service Unavailable', 503)]);

        $this->actingAs($this->internalUser())
            ->withSession($this->ssoSession())
            ->get('/login-sso-probe')
            ->assertOk();

        $this->assertAuthenticated();
    }

    public function test_refresh_diblok_waf_tidak_melogout_user(): void
    {
        Http::fake(['*' => Http::response('<html>Request Rejected</html>', 403, ['Content-Type' => 'text/html'])]);

        $this->actingAs($this->internalUser())
            ->withSession($this->ssoSession())
            ->get('/login-sso-probe')
            ->assertOk();

        $this->assertAuthenticated();
    }

    public function test_refresh_berhasil_menyimpan_refresh_token_baru(): void
    {
        Http::fake(['*' => Http::response([
            'access_token' => 'access-baru',
            'refresh_token' => 'refresh-baru',
            'id_token' => 'id-baru',
        ])]);

        $this->actingAs($this->internalUser())
            ->withSession($this->ssoSession())
            ->get('/login-sso-probe')
            ->assertOk()
            ->assertSessionHas('keycloak_refresh_token', 'refresh-baru')
            ->assertSessionHas('keycloak_id_token', 'id-baru');
    }
}
