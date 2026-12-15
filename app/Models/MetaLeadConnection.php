<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['center_id', 'pipeline_id', 'branch_id', 'page_id', 'page_name', 'page_token', 'form_id', 'enabled', 'last_received_at'])]
class MetaLeadConnection extends Model
{
    protected $hidden = ['page_token'];

    protected function casts(): array
    {
        return ['page_token' => 'encrypted', 'enabled' => 'boolean', 'last_received_at' => 'datetime'];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(MetaLeadDelivery::class, 'connection_id');
    }
}
