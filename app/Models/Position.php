<?php

namespace App\Models;

use App\Enums\PositionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type'])]
class Position extends Model
{
    protected function casts(): array
    {
        return ['type' => PositionType::class];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(EducationCenter::class, 'center_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }
}
