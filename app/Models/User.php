<?php

namespace App\Models;

use Carbon\Carbon;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable, HasRoles, LogsActivity;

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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'nip', 'type']);
    }

    /**
     * ✅ UPDATED: Only internal users with roles can access admin panel
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // User eksternal tidak bisa akses panel admin
        if ($this->type === 'eksternal') {
            return false;
        }

        // User internal harus punya role
        return $this->type === 'internal' && $this->hasAnyRole();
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

    /**
     * Check if user has any role
     */
    public function hasAnyRole(): bool
    {
        return $this->roles->isNotEmpty();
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
}
