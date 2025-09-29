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

class User extends Authenticatable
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
        'nik',
        'password_changed_at',
        'force_password_change',
        'cas_username',
        'cas_attributes',
        'last_login_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'cas_attributes'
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
            'cas_attributes' => 'json',
            'last_login_at' => 'datetime'
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email']);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        //return str_ends_with($this->email, '@yourdomain.com') && $this->hasVerifiedEmail();
        return $this->email == 'muhammadruslan@ulbi.ac.id';
    }

    /**
     * Check if password has expired
     */
    public function passwordHasExpired(): bool
    {
        $lastChanged = $this->password_changed_at ?? $this->created_at;
        $monthsSinceChange = Carbon::parse($lastChanged)->diffInMonths(now());

        return $monthsSinceChange >= 3 || $this->force_password_change;
    }

    /**
     * Update password and reset expiration
     */
    public function updatePassword(string $password): void
    {
        $this->update([
            'password' => bcrypt($password),
            'password_changed_at' => now(),
            'force_password_change' => false,
        ]);
    }

    /**
     * Calculate days until password expires
     */
    public function daysUntilPasswordExpires(): int
    {
        $lastChanged = $this->password_changed_at ?? $this->created_at;
        $expiresAt = Carbon::parse($lastChanged)->addMonths(config('auth.password_expiration.months'));
        return now()->diffInDays($expiresAt, false);
    }

    /**
     * Check if user is authenticated via CAS
     */
    public function isCasUser(): bool
    {
        return !empty($this->cas_username);
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(): void
    {
        $this->update([
            'last_login_at' => now()
        ]);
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
     * Get attribute from CAS data
     */
    public function getCasAttribute(string $key, $default = null)
    {
        $attributes = json_decode($this->cas_attributes, true);
        return $attributes[$key] ?? $default;
    }

    /**
     * Force password change for next login
     */
    public function forcePasswordChange(): void
    {
        $this->update([
            'force_password_change' => true
        ]);
    }
}
