<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const SUSPENDED_MESSAGE = 'Your account has been suspended. Please contact support.';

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
            'is_admin' => 'boolean',
        ];
    }

    public function role(){
        return $this->belongsTo(Role::class);
    }

    public function advertisements(){
        return $this->hasMany(Advertisement::class);
    }

    public function oauthIdentities(){
        return $this->hasMany(OauthIdentity::class);
    }

    public function moderations(){
        return $this->hasMany(AdModeration::class, 'moderator_id');
    }

    /** Case-insensitive search by name or email. */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $query->when($term, fn ($query) => $query->where(fn ($query) => $query
            ->whereLike('name', "%{$term}%")
            ->orWhereLike('email', "%{$term}%")));
    }

    public function isAdmin(): bool
    {
        return $this->role?->slug === 'admin';
    }

    /** Route name of the page to open after logging in. */
    public function homeRoute(): string
    {
        return match ($this->role?->slug) {
            'admin' => 'admin.dashboard',
            'moderator' => 'admin.moderation.index',
            default => 'welcome',
        };
    }

    public function isStaff(): bool
    {
        return in_array($this->role?->slug, ['admin', 'moderator'], true);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }
}
