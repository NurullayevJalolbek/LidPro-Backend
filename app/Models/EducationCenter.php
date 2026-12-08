<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['owner_user_id', 'name', 'phone', 'is_active'])]
class EducationCenter extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class, 'center_id');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'center_id');
    }

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class, 'center_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'center_users', 'center_id', 'user_id')->withPivot('is_active', 'manages_credentials')->withTimestamps();
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->owner_user_id === $user->getKey();
    }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user): void {
            $query->where('owner_user_id', $user->getKey())->orWhere(function (Builder $query) use ($user): void {
                $query->where('is_active', true)->whereHas('members', fn (Builder $members) => $members->whereKey($user->getKey())->where('center_users.is_active', true));
            });
        });
    }
}
