<?php

namespace App\Models;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['center_id', 'pipeline_id', 'branch_id', 'assignee_id', 'name', 'phone', 'email', 'note', 'stage', 'source',
    'meta_lead_id', 'meta_form_id', 'meta_ad_id', 'answers', 'received_at', 'archived_at'])]
class Lead extends Model
{
    protected function casts(): array
    {
        return ['stage' => LeadStage::class, 'source' => LeadSource::class, 'answers' => 'encrypted:array',
            'received_at' => 'datetime', 'archived_at' => 'datetime'];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
