<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name', 'logo', 'director_name', 'phone', 'second_phone', 'region', 'district', 'address', 'tax_id', 'bank_name', 'bank_code',
    'region_id', 'locality_id', 'activity_code', 'account_number', 'passport_series', 'passport_number', 'passport_issued_at', 'passport_issuer',
    'director_address', 'director_birth_date', 'is_active', 'latitude', 'longitude',
])]
class Company extends Model
{
    public const PRIVATE_FIELDS = [
        'account_number', 'passport_series', 'passport_number', 'passport_issued_at', 'passport_issuer', 'director_address', 'director_birth_date',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'latitude' => 'float', 'longitude' => 'float', ...array_fill_keys(self::PRIVATE_FIELDS, 'encrypted')];
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'locality_id');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(EducationCenter::class, 'center_id');
    }
}
