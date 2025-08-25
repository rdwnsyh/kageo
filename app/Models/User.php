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
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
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
}
