<?php

namespace App\Policies;

use App\Models\User;
use App\Models\DataKoleksi;
use Illuminate\Auth\Access\HandlesAuthorization;

class DataKoleksiPolicy
{
    use HandlesAuthorization;

    protected function isStorageContext(): bool
    {
        // 1. Check current URL / route
        if (request()->is('*/lihat-data-storage*') || request()->routeIs('filament.admin.resources.lihat-data-storage.*')) {
            return true;
        }

        // 2. Check referer header (since Livewire requests are sent to /livewire/update)
        $referer = request()->headers->get('referer');
        if ($referer) {
            $path = parse_url($referer, PHP_URL_PATH);
            if ($path && str_contains($path, 'lihat-data-storage')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        if ($this->isStorageContext()) {
            return $user->can('view_any_view::storage');
        }
        return $user->can('view_any_data::koleksi');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DataKoleksi $dataKoleksi): bool
    {
        if ($this->isStorageContext()) {
            return $user->can('view_view::storage');
        }
        return $user->can('view_data::koleksi');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('create_data::koleksi');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, DataKoleksi $dataKoleksi): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('update_data::koleksi');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DataKoleksi $dataKoleksi): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('delete_data::koleksi');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('delete_any_data::koleksi');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, DataKoleksi $dataKoleksi): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('force_delete_data::koleksi');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('force_delete_any_data::koleksi');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, DataKoleksi $dataKoleksi): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('restore_data::koleksi');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('restore_any_data::koleksi');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, DataKoleksi $dataKoleksi): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('replicate_data::koleksi');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        if ($this->isStorageContext()) {
            return false;
        }
        return $user->can('reorder_data::koleksi');
    }
}
