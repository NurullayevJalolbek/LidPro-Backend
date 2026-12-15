<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['center_id', 'name', 'stage_labels'])]
class LeadPipeline extends Model
{
    public const DEFAULT_NAME = 'Asosiy savdo';

    protected function casts(): array
    {
        return ['stage_labels' => 'array'];
    }
}
