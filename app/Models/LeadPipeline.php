<?php

namespace App\Models;

use App\Enums\LeadStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['center_id', 'name', 'stage_labels', 'layout'])]
class LeadPipeline extends Model
{
    public const DEFAULT_NAME = 'Asosiy savdo';

    public function inboxUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lead_inbox_users', 'pipeline_id', 'user_id');
    }

    public function stageIds(): array
    {
        return $this->layout['order'] ?? array_column(LeadStage::cases(), 'value');
    }

    public function acceptanceStage(): string
    {
        return $this->layout['accept'] ?? LeadStage::Contact->value;
    }

    protected function casts(): array
    {
        return ['stage_labels' => 'array', 'layout' => 'array'];
    }
}
