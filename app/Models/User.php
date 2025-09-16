<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable,HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'phone_number',
        'password',
        'google2fa_secret', // for 2FA          
        'two_factor_enabled',
        'is_active',
        'last_verification_sent',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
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
            'is_active' => 'boolean',
        ];
    }

    public function primaryRole(): ?string
    {
        // If you still have users.role legacy column, check it first
        if (Schema::hasColumn('users', 'role') && ! empty($this->role)) {return $this->role; }

        return $this->roles()->value('role');   // <— column is 'role'
    }

    public function allRoleAbilities(): array
    {
        $abilities = $this->roles()
            ->pluck('abilities')
            ->flatMap(fn ($set) => $set ?? [])   
            ->unique();                 
        if ($abilities->contains('*')) {
            return ['*'];
        }

        return $abilities->values()->all();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    /**
     * Check if the user has a specific role
     */
    public function hasRole(string $role): bool
    {
        return $this->roles()->where('role', $role)->exists() || 
               (Schema::hasColumn('users', 'role') && $this->role === $role);
    }

    /**
     * Check if the user has any of the given roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return $this->roles()->whereIn('role', $roles)->exists() ||
               (Schema::hasColumn('users', 'role') && in_array($this->role, $roles));
    }

    /**
     * Check if the user can approve content
     */
    public function canApprove(): bool
    {
        return $this->hasAnyRole(['admin', 'superadmin']);
    }

    /**
     * Check if the user is a moderator who needs approval
     */
    public function needsApproval(): bool
    {
        return $this->hasRole('moderator');
    }
}
