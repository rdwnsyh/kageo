<?php

namespace App\Providers\Filament;

use Filament\Pages;
use Filament\Panel;
use Filament\Widgets;
use App\Models\DataKoleksi;
use Filament\PanelProvider;
use App\Models\JenisKoleksi;
use App\Models\SubJenisKoleksi;
use Filament\Support\Colors\Color;
use App\Filament\Pages\LayoutStorage;
use App\Filament\Resources\DataKoleksiResource;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Resources\LoanResource;
use App\Filament\Resources\UserResource;
use Filament\Navigation\NavigationGroup;
use App\Filament\Resources\LantaiResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationBuilder;
use App\Filament\Resources\InboundResource;
use App\Filament\Resources\StorageResource;
use App\Filament\Resources\OutboundResource;
use Filament\FontProviders\GoogleFontProvider;
use App\Filament\Widgets\LoanReturnChartWidget;
use App\Filament\Widgets\PeminjamanChartWidget;
use Illuminate\Session\Middleware\StartSession;
use App\Filament\Resources\JenisKoleksiResource;
use App\Filament\Resources\KelompokKoleksiResource;
use App\Filament\Resources\PengembalianResource;
use Illuminate\Cookie\Middleware\EncryptCookies;
use App\Filament\Widgets\PengembalianChartWidget;
use App\Filament\Resources\SubJenisKoleksiResource;
use App\Filament\Resources\ViewStorageResource;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use BezhanSalleh\FilamentShield\Resources\RoleResource;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Rmsramos\Activitylog\ActivitylogPlugin;
use Rmsramos\Activitylog\Resources\ActivitylogResource;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandLogo(asset('images/kageo.png'))
            ->brandLogoHeight('3rem')
            ->colors([
                //'danger' => Color::Red,
                //'gray' => Color::Zinc,
                //'info' => Color::Blue,
                'primary' => Color::Indigo,
                //'success' => Color::Emerald,
                //'warning' => Color::Orange,
            ])
            ->font('Inter', provider: GoogleFontProvider::class)
            ->darkMode(false)
            ->favicon(asset('images/favicon.ico'))
            ->databaseNotifications()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([])
            //->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                //Widgets\AccountWidget::class,
                StatsOverview::class,          // Widget pertama                
                PeminjamanChartWidget::class,
                PengembalianChartWidget::class,
                LoanReturnChartWidget::class,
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
            ])
            ->authMiddleware([
                Authenticate::class,

            ])
            ->plugins([
                \BezhanSalleh\FilamentShield\FilamentShieldPlugin::make(),
            ])
            ->plugins([
                ActivitylogPlugin::make(),
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                return $builder->groups([
                    NavigationGroup::make()
                        ->items([
                            ...Dashboard::getNavigationItems(),
                        ]),
                    NavigationGroup::make('Master Data')
                        ->items([
                            ...DataKoleksiResource::getNavigationItems(),
                            ...ViewStorageResource::getNavigationItems(),
                        ]),
                     NavigationGroup::make('Jenis Koleksi Geologi')
                        ->items([
                            ...KelompokKoleksiResource::getNavigationItems(),
                            ...JenisKoleksiResource::getNavigationItems(),
                            ...SubJenisKoleksiResource::getNavigationItems(),
                        ]),
                    NavigationGroup::make('Transaksi')
                        ->items([
                            ...LoanResource::getNavigationItems(),
                            ...PengembalianResource::getNavigationItems(),
                            // ...InboundResource::getNavigationItems(),
                            // ...OutboundResource::getNavigationItems(),
                        ]),
                    
                   
                    NavigationGroup::make('Storage Location')
                        ->items([
                            ...StorageResource::getNavigationItems(),
                            ...LantaiResource::getNavigationItems(),
                        ]),
                    NavigationGroup::make('User Management')
                        ->items([
                            ...UserResource::getNavigationItems(),
                            ...RoleResource::getNavigationItems(),
                            ...ActivitylogResource::getNavigationItems(),
                        ]),
                ]);
            });
    }
}
