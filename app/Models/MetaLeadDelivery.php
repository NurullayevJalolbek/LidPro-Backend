<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['connection_id', 'lead_id', 'form_id', 'platform', 'available_at', 'processed_at', 'attempts', 'last_error'])]
class MetaLeadDelivery extends Model
{
    protected function casts(): array
    {
        return ['available_at' => 'datetime', 'processed_at' => 'datetime'];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(MetaLeadConnection::class, 'connection_id');
    }
}
