<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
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
        'password',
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
        // by default it looks for role_user pivot with user_id / role_id
    }
}
