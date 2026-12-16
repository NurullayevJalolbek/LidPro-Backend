<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['center_id', 'slug', 'organization', 'email', 'phone', 'texts'])]
class PrivacyPolicy extends Model
{
    public const GLOBAL_SLUG = '_global';

    protected function casts(): array
    {
        return ['texts' => 'array'];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(EducationCenter::class, 'center_id');
    }
}
