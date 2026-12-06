<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name', 'director_name', 'phone', 'second_phone', 'region', 'district', 'address', 'tax_id', 'bank_name', 'bank_code',
    'activity_code', 'account_number', 'passport_series', 'passport_number', 'passport_issued_at', 'passport_issuer',
    'director_address', 'director_birth_date', 'is_active',
])]
class Company extends Model
{
    public const PRIVATE_FIELDS = [
        'account_number', 'passport_series', 'passport_number', 'passport_issued_at', 'passport_issuer', 'director_address', 'director_birth_date',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', ...array_fill_keys(self::PRIVATE_FIELDS, 'encrypted')];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(EducationCenter::class, 'center_id');
    }
}
