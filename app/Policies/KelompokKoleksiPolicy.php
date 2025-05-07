<?php

namespace App\Policies;

use App\Models\User;
use App\Models\KelompokKoleksi;
use Illuminate\Auth\Access\HandlesAuthorization;

class KelompokKoleksiPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_kelompok::koleksi');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, KelompokKoleksi $kelompokKoleksi): bool
    {
        return $user->can('view_kelompok::koleksi');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_kelompok::koleksi');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, KelompokKoleksi $kelompokKoleksi): bool
    {
        return $user->can('update_kelompok::koleksi');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, KelompokKoleksi $kelompokKoleksi): bool
    {
        return $user->can('delete_kelompok::koleksi');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_kelompok::koleksi');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, KelompokKoleksi $kelompokKoleksi): bool
    {
        return $user->can('force_delete_kelompok::koleksi');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_kelompok::koleksi');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, KelompokKoleksi $kelompokKoleksi): bool
    {
        return $user->can('restore_kelompok::koleksi');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_kelompok::koleksi');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, KelompokKoleksi $kelompokKoleksi): bool
    {
        return $user->can('replicate_kelompok::koleksi');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_kelompok::koleksi');
    }
}
