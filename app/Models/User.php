<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\RoleType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'login', 'username', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'web';

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_slug');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function staffProfiles(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function centerMemberships(): HasMany
    {
        return $this->hasMany(CenterUser::class);
    }

    public function ownedCenters(): HasMany
    {
        return $this->hasMany(EducationCenter::class, 'owner_user_id');
    }

    public function canManageCredentialsFor(EducationCenter $center): bool
    {
        $managed = $this->pivot?->manages_credentials
            ?? $this->centerMemberships()->where('center_id', $center->id)->where('manages_credentials', true)->exists();

        return $managed && $this->role_slug === null
            && ! ($this->owned_centers_exists ?? $this->ownedCenters()->exists())
            && ! ($this->other_center_memberships_exists ?? $this->centerMemberships()->where('center_id', '!=', $center->id)->exists());
    }

    public function branchAssignments(): HasMany
    {
        return $this->hasMany(BranchUser::class);
    }

    protected function login(): Attribute
    {
        return Attribute::set(fn (string $value): string => Str::lower(trim($value)));
    }

    protected function username(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->login,
            set: fn (string $value): array => ['login' => Str::lower(trim($value))],
        );
    }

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
            'role_slug' => RoleType::class,
            'client_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
