<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['center_id', 'user_id', 'name', 'phone', 'position', 'hired_at', 'is_active', 'note'])]
class Staff extends Model
{
    protected $table = 'staff';

    protected function casts(): array
    {
        return ['hired_at' => 'date', 'is_active' => 'boolean'];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(EducationCenter::class, 'center_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
