<?php

namespace App\Models;

use App\Enums\RegionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected function casts(): array
    {
        return ['type' => RegionType::class];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Region::class, 'region_id');
    }
}
