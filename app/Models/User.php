<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Carbon\Carbon;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Spatie\Permission\Traits\HasRoles;

use Filament\Models\Contracts\HasAvatar;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail, HasAvatar
{
    use HasFactory, Notifiable, HasRoles, LogsActivity;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if ($user->password && !$user->password_changed_at) {
                $user->password_changed_at = now();
            }
        });

        static::updating(function ($user) {
            if ($user->isDirty('password') && !$user->isDirty('password_changed_at')) {
                $user->password_changed_at = now();
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'nip',
        'email_verified_at',
        'type',
        'person_id',
        'foto',
        'password_changed_at',
        'force_password_change',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_changed_at' => 'datetime',
            'force_password_change' => 'boolean',
        ];
    }

    // ✅ TAMBAHKAN: Mutator untuk password
    /**
     * Set password attribute
     * User internal tidak perlu password (login via SSO)
     */
    public function setPasswordAttribute($value)
    {
        // Jika user internal, set password ke null
        if ($this->type === 'internal') {
            $this->attributes['password'] = null;
            return;
        }

        // Jika user eksternal dan password tidak kosong
        if (!empty($value)) {
            $this->attributes['password'] = $value;
        }
    }

    /**
     * Kirim email reset password lewat API Noreply Mail ESDM, bukan SMTP.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Kirim email verifikasi lewat API Noreply Mail ESDM, bukan SMTP.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyEmailNotification());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'nip', 'type']);
    }

    /**
     * ✅ UPDATED: User dengan permissions dapat access admin panel
     * Logika: 
     * - User tanpa role: tidak bisa akses
     * - User tanpa permission (count = 0): tidak bisa akses
     * - User dengan permission (count != 0): bisa akses berdasarkan role_has_permissions
     * 
     * Note: Baik user internal maupun eksternal bisa akses admin jika punya permission
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Peminjam & Pengunjung cannot access admin panel
        if ($this->hasAnyRole(['Peminjam', 'Pengunjung'])) {
            return false;
        }

        // User harus punya role
        if ($this->roles->isEmpty()) {
            return false;
        }

        // ✅ Check permission count dari role_has_permissions
        // Jika permission count = 0, user tidak bisa akses admin panel
        $permissionCount = $this->getPermissionCount();

        return $permissionCount > 0;
    }

    /**
     * ✅ Get total permission count dari role user
     * Membaca dari role_has_permissions
     */
    public function getPermissionCount(): int
    {
        try {
            // Get semua role IDs dari user
            $roleIds = $this->roles()->pluck('id')->toArray();

            if (empty($roleIds)) {
                return 0;
            }

            // Count permission dari role_has_permissions
            $permissionCount = \Illuminate\Support\Facades\DB::table('role_has_permissions')
                ->whereIn('role_id', $roleIds)
                ->distinct()
                ->count('permission_id');

            return $permissionCount;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error getting permission count', [
                'user_id' => $this->id,
                'error' => $e->getMessage()
            ]);
            return 0;
        }
    }

    /**
     * Check if user is internal (pegawai ESDM dari SIPEG)
     */
    public function isInternal(): bool
    {
        return $this->type === 'internal';
    }

    /**
     * Check if user is external
     */
    public function isExternal(): bool
    {
        return $this->type === 'eksternal';
    }

    /**
     * Get user's role names
     */
    public function getRoleNames(): array
    {
        return $this->roles->pluck('name')->toArray();
    }

    // ─── Role Helper Methods ────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isDataEntry(): bool
    {
        return $this->hasAnyRole(['Data Entry', 'Petugas Data Entry']);
    }

    public function isKurator(): bool
    {
        return $this->hasRole('Kurator');
    }

    public function isVerifikator(): bool
    {
        return $this->hasRole('Verifikator');
    }

    /**
     * Relasi ke scope koleksi user (untuk Kurator & Verifikator).
     */
    public function collectionScopes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserCollectionScope::class);
    }

    /**
     * Apply scope koleksi user ke query DataKoleksi.
     *
     * Logika:
     * - Jika $roleName diberikan, prioritaskan scope dengan role_name tersebut atau role_name NULL.
     * - scope hanya kelompok → where kelompok_koleksi_id = scope.kelompok_koleksi_id
     * - scope hanya jenis    → where jenis_koleksi_id = scope.jenis_koleksi_id
     * - scope keduanya       → where kelompok = X AND jenis = Y
     * - multiple baris       → OR antar baris
     */
    public function applyCollectionScopeToQuery(\Illuminate\Database\Eloquent\Builder $query, ?string $roleName = null): \Illuminate\Database\Eloquent\Builder
    {
        $allScopes = $this->collectionScopes()->get();

        if ($allScopes->isEmpty()) {
            // Kurator & Verifikator tanpa scope spesifik → dapat mengakses semua kelompok koleksi
            if ($this->isKurator() || $this->isVerifikator()) {
                return $query;
            }
            return $query;
        }

        $scopes = $allScopes;
        if ($roleName) {
            $roleSpecificScopes = $allScopes->filter(function ($scope) use ($roleName) {
                if (is_null($scope->role_name)) {
                    return true;
                }
                if ($roleName === 'Data Entry') {
                    return in_array($scope->role_name, ['Data Entry', 'Petugas Data Entry']);
                }
                return $scope->role_name === $roleName;
            });

            if ($roleSpecificScopes->isNotEmpty()) {
                $scopes = $roleSpecificScopes;
            }
        }

        return $query->where(function ($q) use ($scopes) {
            foreach ($scopes as $scope) {
                $q->orWhere(function ($sub) use ($scope) {
                    if ($scope->kelompok_koleksi_id && $scope->jenis_koleksi_id) {
                        // Keduanya diisi: match kelompok DAN jenis
                        $sub->where('kelompok_koleksi_id', $scope->kelompok_koleksi_id)
                            ->where('jenis_koleksi_id', $scope->jenis_koleksi_id);
                    } elseif ($scope->kelompok_koleksi_id) {
                        // Hanya kelompok: semua jenis dalam kelompok itu
                        $sub->where('kelompok_koleksi_id', $scope->kelompok_koleksi_id);
                    } elseif ($scope->jenis_koleksi_id) {
                        // Hanya jenis: tanpa peduli kelompok
                        $sub->where('jenis_koleksi_id', $scope->jenis_koleksi_id);
                    }
                });
            }
        });
    }

    /**
     * Apply scope role dan collection scope user ke query DataKoleksi.
     */
    public function applyRoleScopeToDataKoleksiQuery(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        // Super admin, Administrator, Admin Koleksi, Manajemen: lihat semua
        if ($this->isSuperAdmin() || $this->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi']) || $this->isManajemen()) {
            return $query;
        }

        // Data Entry, Kurator & Verifikator: data sesuai collection scope (jika ada, jika tidak ada tampilkan semua)
        if ($this->isDataEntry() || $this->isKurator() || $this->isVerifikator()) {
            $hasRoleScopedEntries = $this->collectionScopes()->whereNotNull('role_name')->exists();
            if ($hasRoleScopedEntries) {
                return $query->where(function ($q) {
                    if ($this->isDataEntry()) {
                        $q->orWhere(function ($sub) {
                            $sub->whereIn('workflow_status', [\App\Models\DataKoleksi::WORKFLOW_DRAFT, \App\Models\DataKoleksi::WORKFLOW_KURATOR]);
                            $this->applyCollectionScopeToQuery($sub, 'Data Entry');
                        });
                    }
                    if ($this->isKurator()) {
                        $q->orWhere(function ($sub) {
                            $sub->whereIn('workflow_status', [
                                \App\Models\DataKoleksi::WORKFLOW_KURATOR,
                                \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                            ]);
                            $this->applyCollectionScopeToQuery($sub, 'Kurator');
                        });
                    }
                    if ($this->isVerifikator()) {
                        $q->orWhere(function ($sub) {
                            $sub->whereIn('workflow_status', [
                                \App\Models\DataKoleksi::WORKFLOW_VERIFIKATOR,
                                \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                            ]);
                            $this->applyCollectionScopeToQuery($sub, 'Verifikator');
                        });
                    }
                });
            }

            return $this->applyCollectionScopeToQuery($query);
        }

        // Registrar: data status registrar, selesai, dan dikembalikan ke verifikator
        if ($this->isRegistrar()) {
            return $query->whereIn('workflow_status', [
                \App\Models\DataKoleksi::WORKFLOW_REGISTRAR,
                \App\Models\DataKoleksi::WORKFLOW_SELESAI,
                \App\Models\DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
            ]);
        }

        // Admin BMN
        if ($this->isAdminBmn()) {
            return $query->whereIn('workflow_status', [
                \App\Models\DataKoleksi::WORKFLOW_SELESAI,
                'PENETAPAN_NUP',
            ]);
        }

        return $query;
    }

    public function isRegistrar(): bool
    {
        return $this->hasRole('Registrar');
    }

    public function isAdminBmn(): bool
    {
        return $this->hasRole('Admin BMN');
    }

    /**
     * Role Manajemen: hanya memantau laporan & progres input koleksi (read-only).
     */
    public function isManajemen(): bool
    {
        return $this->hasRole('Manajemen');
    }

    /**
     * Get foto URL
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (!$this->foto) {
            return null;
        }

        // Jika foto adalah URL lengkap
        if (filter_var($this->foto, FILTER_VALIDATE_URL)) {
            return $this->foto;
        }

        // Jika foto adalah path relatif
        return asset('storage/' . $this->foto);
    }

    /**
     * Get Filament avatar URL
     */
    public function getFilamentAvatarUrl(): ?string
    {
        return $this->foto_url;
    }

    /**
     * Check if user's password has expired
     */
    public function passwordHasExpired(): bool
    {
        if (!config('auth.password_expiration.enabled', true)) {
            return false;
        }

        if ($this->force_password_change) {
            return true;
        }

        if ($this->isInternal()) {
            return false;
        }

        $lastChanged = $this->password_changed_at ?? $this->created_at;
        if (!$lastChanged) {
            return false;
        }

        $months = config('auth.password_expiration.months', 3);
        return \Carbon\Carbon::parse($lastChanged)->diffInMonths(now()) >= $months;
    }
}
