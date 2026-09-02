<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Auth;

class Dashboard extends BaseDashboard
{
    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        // Izinkan user terautentikasi mencapai mount() agar dapat diarahkan ke halaman yang berhak
        return true;
    }

    public function mount(): void
    {
        $user = Auth::user();

        if ($user) {
            if ($user->can('page_Dashboard')) {
                return;
            }

            $targetUrl = static::getFirstAccessibleUrl($user);

            if ($targetUrl && $targetUrl !== request()->url()) {
                redirect($targetUrl);
                return;
            }
        }
    }

    /**
     * Mendapatkan URL halaman/resource pertama yang dapat diakses oleh user.
     */
    public static function getFirstAccessibleUrl($user): ?string
    {
        if (!$user) {
            return null;
        }

        // 1. Halaman spesifik per role
        if ($user->isManajemen()) {
            return LaporanKoleksi::getUrl();
        }

        if ($user->hasRole('Auditor')) {
            return url('/admin/activitylogs');
        }

        if ($user->isAdminBmn()) {
            return \App\Filament\Resources\PenetapanNupBmnResource::getUrl();
        }

        if ($user->hasAnyRole(['Admin Koleksi', 'Data Entry', 'Petugas Data Entry', 'Kurator', 'Verifikator', 'Registrar'])) {
            return \App\Filament\Resources\DataKoleksiResource::getUrl();
        }

        // 2. Navigasi dinamis Filament sebagai fallback
        try {
            $navigation = filament()->getNavigation();
            foreach ($navigation as $group) {
                foreach ($group->getItems() as $item) {
                    $url = $item->getUrl();
                    if ($url) {
                        $path = parse_url($url, PHP_URL_PATH) ?? '';
                        if (!str_ends_with(rtrim($path, '/'), '/admin')) {
                            return $url;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Mengabaikan error pencarian navigasi
        }

        return null;
    }
}

