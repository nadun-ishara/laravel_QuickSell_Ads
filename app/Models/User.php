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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

#[Fillable(['name', 'email', 'password', 'role_id', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const INVITATION_DAYS = 3;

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

    public function staff(){
        return $this->hasOne(Staff::class);
    }

    /** Can this person open the given admin page? See Staff::PAGES. */
    public function canOpen(string $page): bool
    {
        return match ($this->role?->slug) {
            'admin' => true,
            'moderator' => in_array($page, $this->staff->permissions ?? Staff::DEFAULT_PERMISSIONS, true),
            default => false,
        };
    }

    public function canOpenAny(array $pages): bool
    {
        return collect($pages)->contains(fn (string $page) => $this->canOpen($page));
    }

    private function firstStaffPage(): string
    {
        $page = collect(Staff::PAGES)->first(fn (array $details, string $page) => $this->canOpen($page));

        return $page[2] ?? 'welcome';
    }

    /** Create or update the staff details that belong to this account. */
    public function saveStaffDetails(array $data = []): void
    {
        $staff = $this->staff()->firstOrNew([], ['permissions' => Staff::DEFAULT_PERMISSIONS]);
        $staff->fill($data)->save();
        $this->setRelation('staff', $staff);
    }

    /** Change the role and keep the staff table in step with it. */
    public function changeRole(Role $role): void
    {
        DB::transaction(function () use ($role) {
            $this->role()->associate($role)->save();

            $this->isStaff() ? $this->saveStaffDetails() : $this->staff()->delete();
        });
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
            'moderator' => $this->firstStaffPage(),
            default => 'welcome',
        };
    }

    public function isStaff(): bool
    {
        return in_array($this->role?->slug, ['admin', 'moderator'], true);
    }

    /** Added to the staff, but has not created a password yet (or used Google to log in). */
    public function isInvited(): bool
    {
        return $this->isStaff() && $this->password === null && $this->oauthIdentities->isEmpty();
    }

    /** Signed link for the invitation email. The hash stops old links if the email changes. */
    public function invitationUrl(): string
    {
        return URL::temporarySignedRoute('staff.invitation', now()->addDays(self::INVITATION_DAYS), [
            'user' => $this->id,
            'hash' => sha1($this->email),
        ]);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }
}
