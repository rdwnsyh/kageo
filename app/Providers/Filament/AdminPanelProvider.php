<?php
// filepath: d:\laragon\www\kageo\app\Providers\Filament\AdminPanelProvider.php

namespace App\Providers\Filament;

use Filament\Pages;
use Filament\Panel;
use Filament\Widgets;
use App\Models\DataKoleksi;
use Filament\PanelProvider;
use App\Models\JenisKoleksi;
use Filament\Pages\Dashboard;
use App\Models\SubJenisKoleksi;
use Filament\Support\Colors\Color;
use Illuminate\Support\Facades\DB;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Filament\Pages\LayoutStorage;
use App\Filament\Pages\LaporanKoleksi;
use App\Filament\Widgets\Laporan\LaporanPerKelompokChart;
use App\Filament\Widgets\Laporan\LaporanPerPetugasChart;
use App\Filament\Widgets\Laporan\LaporanRingkasanStats;
use App\Filament\Widgets\Laporan\LaporanStatusRegistrasiStats;
use App\Filament\Widgets\Laporan\LaporanTrenInputChart;
use Illuminate\Support\Facades\Cache;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Resources\LoanResource;
use App\Filament\Resources\UserResource;
use Filament\Navigation\NavigationGroup;
use App\Filament\Resources\LantaiResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationBuilder;
use App\Filament\Resources\InboundResource;
use App\Filament\Resources\StorageResource;
use App\Filament\Resources\PenetapanNupBmnResource;
use Rmsramos\Activitylog\ActivitylogPlugin;
use App\Filament\Resources\OutboundResource;
use Filament\FontProviders\GoogleFontProvider;
use App\Filament\Resources\DataKoleksiResource;
use App\Filament\Resources\ViewStorageResource;
use App\Filament\Resources\UmurGeologiResource;
use Illuminate\Session\Middleware\StartSession;
use App\Filament\Resources\JenisKoleksiResource;
use App\Filament\Resources\PengembalianResource;
use Illuminate\Cookie\Middleware\EncryptCookies;
use App\Filament\Widgets\KoleksiPerStorageChartWidget;
use App\Filament\Widgets\PeminjamanPengembalianBulananChartWidget;
use App\Filament\Widgets\PeminjamanBulananChartWidget;
use App\Filament\Widgets\PengembalianBulananChartWidget;
use App\Filament\Widgets\KoleksiPerStatusChartWidget;
use App\Filament\Widgets\KoleksiPerRuangPenyimpananChartWidget;
use App\Filament\Widgets\KoleksiPerKondisiChartWidget;
use App\Filament\Resources\KelompokKoleksiResource;
use App\Filament\Resources\SubJenisKoleksiResource;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Filament\Resources\Shield\RoleResource;
use Rmsramos\Activitylog\Resources\ActivitylogResource;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use App\Filament\Pages\Auth\Login;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->loginRouteSlug('login')
            ->brandLogo(asset('images/kageo.png'))
            ->brandLogoHeight('3rem')
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->font('Inter', provider: GoogleFontProvider::class)
            ->defaultThemeMode(\Filament\Enums\ThemeMode::Light)
            ->darkMode(false)
            ->favicon(asset('images/favicon.ico'))
            ->sidebarCollapsibleOnDesktop()
            ->globalSearch(false)
            ->databaseNotifications()

            // Tampilkan versi aplikasi (footer panel & halaman login)
            ->renderHook(
                PanelsRenderHook::FOOTER,
                fn() => view('components.app-version')
            )

            // ✅ Render Hook untuk inject SIPEG data
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn() => $this->renderSipegUserInfo()
            )
            // ✅ Beri nilai header penanda Livewire (agar tak dibuang proxy/WAF
            //    yang menghapus header ber-nilai kosong). Server cek keberadaan saja.
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn() => '<script>
                    document.addEventListener("livewire:init", () => {
                        Livewire.hook("request", ({ options }) => {
                            options.headers["X-Livewire"] = "1";
                        });
                    });
                </script>'
            )
            // ✅ Render Hook untuk custom header & sidebar style
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn() => '<style>
                    .fi-topbar,
                    header.fi-topbar,
                    .fi-sidebar-header {
                        background-image: none !important;
                        background-color: #fed100 !important;
                    }
                    .fi-topbar nav,
                    nav.fi-topbar-nav,
                    .fi-topbar > div {
                        background-color: transparent !important;
                        background-image: none !important;
                    }
                    .dark .fi-topbar,
                    .dark header.fi-topbar,
                    .dark .fi-sidebar-header {
                        background-image: none !important;
                        background-color: #fed100 !important;
                        border-bottom-color: #1f1f1f !important;
                    }
                    .fi-topbar,
                    .fi-topbar *,
                    .fi-topbar button,
                    .fi-topbar button *,
                    .fi-topbar a,
                    .fi-topbar svg,
                    .fi-sidebar-header button,
                    .fi-sidebar-header button *,
                    .fi-sidebar-header svg {
                        color: #000000 !important;
                    }
                    .fi-topbar button:hover,
                    .fi-sidebar-header button:hover {
                        background-color: rgba(0, 0, 0, 0.08) !important;
                    }
                    .dark .fi-topbar,
                    .dark .fi-topbar *,
                    .dark .fi-topbar button,
                    .dark .fi-topbar button *,
                    .dark .fi-topbar a,
                    .dark .fi-topbar svg,
                    .dark .fi-sidebar-header button,
                    .dark .fi-sidebar-header button *,
                    .dark .fi-sidebar-header svg {
                        color: #000000 !important;
                    }
                    .dark .fi-topbar button:hover,
                    .dark .fi-sidebar-header button:hover {
                        background-color: rgba(0, 0, 0, 0.15) !important;
                    }
                    .dark .fi-sidebar {
                        background-color: #000000 !important;
                        border-color: #1f1f1f !important;
                    }
                    .dark .fi-sidebar-nav {
                        background-color: #000000 !important;
                    }
                    .dark .fi-sidebar-item {
                        color: #e5e7eb !important;
                    }
                    .dark .fi-sidebar-item:hover {
                        background-color: #1a1a1a !important;
                    }
                    .dark .fi-sidebar-item-active {
                        background-color: #2a2a2a !important;
                    }
                    .dark .fi-sidebar-group-label {
                        color: #9ca3af !important;
                    }
                </style>'
            )

            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([])
            ->widgets([
                StatsOverview::class,
                PeminjamanBulananChartWidget::class,
                PengembalianBulananChartWidget::class,
                PeminjamanPengembalianBulananChartWidget::class,
                KoleksiPerStorageChartWidget::class,
                KoleksiPerStatusChartWidget::class,
                KoleksiPerRuangPenyimpananChartWidget::class,
                KoleksiPerKondisiChartWidget::class,
            ])
            // Widget laporan hanya dirender di halaman Laporan Input Koleksi,
            // jadi cukup didaftarkan sebagai komponen Livewire (bukan widget dashboard).
            ->livewireComponents([
                LaporanStatusRegistrasiStats::class,
                LaporanRingkasanStats::class,
                LaporanTrenInputChart::class,
                LaporanPerPetugasChart::class,
                LaporanPerKelompokChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                \App\Http\Middleware\FilamentSSOLogout::class,
                // Panel Filament tidak memakai grup middleware 'web', jadi
                // sinkronisasi sesi SSO harus didaftarkan di sini juga.
                \App\Http\Middleware\CheckKeycloakSession::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                \App\Http\Middleware\CheckPasswordExpiration::class,
            ])

            ->plugins([
                FilamentShieldPlugin::make(),
                ActivitylogPlugin::make(),
            ])
            ->userMenuItems([
                MenuItem::make()
                    ->label(function () {
                        $user = Auth::user();
                        $role = $user ? self::getUserRole($user) : 'User';
                        return 'Role: ' . $role;
                    })
                    ->icon('heroicon-o-shield-check')
                    ->url('#'),
                MenuItem::make()
                    ->label(function () {
                        $user = Auth::user();
                        if ($user && $user->nip) {
                            $sipegData = self::getCachedSipegData($user->nip);
                            if (is_array($sipegData) && !empty($sipegData['kode_org']) && $sipegData['kode_org'] !== '-') {
                                return 'Unit: ' . $sipegData['kode_org'];
                            }
                        }
                        return 'Unit: Museum Geologi';
                    })
                    ->icon('heroicon-o-building-office')
                    ->url('#'),
                MenuItem::make()
                    ->label(function () {
                        $user = Auth::user();
                        if ($user && $user->nip) {
                            $sipegData = self::getCachedSipegData($user->nip);
                            if (is_array($sipegData) && !empty($sipegData['jabatan']) && $sipegData['jabatan'] !== '-') {
                                return 'Jabatan: ' . $sipegData['jabatan'];
                            }
                        }
                        $role = $user ? self::getUserRole($user) : 'Staf';
                        return 'Jabatan: ' . $role;
                    })
                    ->icon('heroicon-o-briefcase')
                    ->url('#'),
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                return $builder->groups([
                    NavigationGroup::make()
                        ->items([
                            ...(auth()->user()?->can('page_Dashboard')
                                ? Dashboard::getNavigationItems()
                                : []),
                        ]),
                    NavigationGroup::make('Master Data')
                        ->items([
                            ...(DataKoleksiResource::canViewAny() ? DataKoleksiResource::getNavigationItems() : []),
                            ...(ViewStorageResource::canViewAny() ? ViewStorageResource::getNavigationItems() : []),
                            ...(UmurGeologiResource::canViewAny() ? UmurGeologiResource::getNavigationItems() : []),
                        ]),
                    NavigationGroup::make('Jenis Koleksi Geologi')
                        ->items([
                            ...(KelompokKoleksiResource::canViewAny() ? KelompokKoleksiResource::getNavigationItems() : []),
                            ...(JenisKoleksiResource::canViewAny() ? JenisKoleksiResource::getNavigationItems() : []),
                            ...(SubJenisKoleksiResource::canViewAny() ? SubJenisKoleksiResource::getNavigationItems() : []),
                        ])
                        ->collapsible()
                        ->collapsed(),
                    NavigationGroup::make('Transaksi')
                        ->items([
                            ...(LoanResource::canViewAny() ? LoanResource::getNavigationItems() : []),
                            ...(PengembalianResource::canViewAny() ? PengembalianResource::getNavigationItems() : []),
                            // ...InboundResource::getNavigationItems(),
                            // ...OutboundResource::getNavigationItems(),
                        ]),
                    NavigationGroup::make('BMN')
                        ->items([
                            ...(PenetapanNupBmnResource::canViewAny() ? PenetapanNupBmnResource::getNavigationItems() : []),
                        ]),
                    NavigationGroup::make('Laporan')
                        ->items([
                            ...(auth()->check() && LaporanKoleksi::canAccess()
                                ? LaporanKoleksi::getNavigationItems()
                                : []),
                        ]),
                    NavigationGroup::make('Storage Location')
                        ->items([
                            ...(StorageResource::canViewAny() ? StorageResource::getNavigationItems() : []),
                            ...(LantaiResource::canViewAny() ? LantaiResource::getNavigationItems() : []),
                        ]),
                    NavigationGroup::make('User Management')
                        ->items([
                            ...(UserResource::canViewAny() ? UserResource::getNavigationItems() : []),
                            ...(RoleResource::canViewAny() ? RoleResource::getNavigationItems() : []),
                            ...(ActivitylogResource::canViewAny() ? ActivitylogResource::getNavigationItems() : []),
                        ]),
                ]);
            });
    }

    /**
     * ✅ Render SIPEG User Info
     */
    protected function renderSipegUserInfo(): string
    {
        $user = Auth::user();

        // Only for internal users
        if (!$user || $user->type !== 'internal' || !$user->nip) {
            return '';
        }

        $sipegData = self::getCachedSipegData($user->nip);

        // ✅ Tambah informasi role user
        $userRole = self::getUserRole($user);

        if (!$sipegData) {
            return '';
        }

        return '';
    }

    /**
     * ✅ Get SIPEG Data with Cache
     */
    public static function getSipegData(string $nip): ?array
    {
        try {
            $result = Cache::remember("sipeg_user_menu_{$nip}", now()->addMinutes(10), function () use ($nip) {
                Log::info('Fetching SIPEG data for user menu', ['nip' => $nip]);

                $response = Http::withHeaders([
                    'APIKey' => 'SIPEG',
                    'client-id' => config('services.sipeg.client_id'),
                    'client-secret' => config('services.sipeg.client_secret'),
                ])
                    ->withOptions(['verify' => config('services.sipeg.verify_ssl', false)])
                    // Ini dipanggil di jalur render topbar tiap halaman panel (cache-miss
                    // tiap 10 menit), jadi timeout dibuat pendek supaya sandbox SIPEG yang
                    // lambat tidak nge-block load halaman lama-lama.
                    ->timeout(3)
                    ->get(config('services.sipeg.base_url') . '/sipeg/employee-all', [
                        'nip' => $nip
                    ]);

                if (!$response->successful()) {
                    Log::error('SIPEG API Error', [
                        'status' => $response->status(),
                        'body' => $response->body()
                    ]);

                    // Cache::remember() memperlakukan null sebagai "belum ada cache" dan
                    // akan memanggil ulang closure ini (hit API SIPEG) di setiap request.
                    // false tetap falsy untuk pemanggil, tapi bisa di-cache.
                    return false;
                }

                $data = $response->json();
                $employee = isset($data['data'][0]) ? $data['data'][0] : $data;

                if (!isset($employee['nip'])) {
                    return false;
                }

                return [
                    'kode_org' => $employee['kode_org'] ?? '-',
                    'jabatan' => $employee['jabatan'] ?? '-',
                    'es_4' => $employee['es_4'] ?? '-',
                ];
            });

            return $result === false ? null : $result;
        } catch (\Exception $e) {
            Log::error('Error loading SIPEG data for user menu', [
                'error' => $e->getMessage(),
                'nip' => $nip
            ]);
            return null;
        }
    }

    /**
     * Baca info SIPEG dari cache saja, tanpa pernah memanggil API secara
     * langsung. Dipakai di jalur render topbar (dieksekusi di setiap
     * halaman panel) supaya load halaman tidak pernah menunggu API SIPEG.
     * Kalau cache kosong, isi ulang dikirim ke queue di background dan
     * closure ini langsung kembali null (menu jatuh ke label default).
     */
    public static function getCachedSipegData(string $nip): ?array
    {
        $cacheKey = "sipeg_user_menu_{$nip}";
        $cached = Cache::get($cacheKey);

        if ($cached === null) {
            // Cache::add hanya berhasil sekali dalam jendela ini, jadi banyak
            // request/menu item yang cache-miss bersamaan tidak numpuk job.
            if (Cache::add("sipeg_user_menu_warming_{$nip}", true, now()->addSeconds(30))) {
                \App\Jobs\WarmSipegUserMenuCache::dispatch($nip);
            }

            return null;
        }

        return $cached === false ? null : $cached;
    }

    /**
     * ✅ Get User Role - NEW METHOD
     */
    public static function getUserRole($user): string
    {
        try {
            // Check if user has roles (Spatie Permission)
            if (method_exists($user, 'roles')) {
                $roles = $user->roles->pluck('name')->toArray();

                if (!empty($roles)) {
                    // Jika ada multiple roles, gabungkan dengan koma
                    return ucwords(implode(', ', $roles));
                }
            }

            // Check if user has getRoleNames() method
            if (method_exists($user, 'getRoleNames')) {
                $roleNames = $user->getRoleNames()->toArray();
                if (!empty($roleNames)) {
                    return ucwords(implode(', ', $roleNames));
                }
            }

            // Fallback: check database langsung
            $roles = DB::table('model_has_roles')
                ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->where('model_has_roles.model_type', get_class($user))
                ->where('model_has_roles.model_id', $user->id)
                ->pluck('roles.name')
                ->toArray();

            if (!empty($roles)) {
                return ucwords(implode(', ', $roles));
            }

            return 'User'; // Default role
        } catch (\Exception $e) {
            Log::error('Error getting user role', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return 'User';
        }
    }
}
