<?php

namespace App\Http\Resources\Crm;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lead */
class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only(['id', 'pipeline_id', 'branch_id', 'assignee_id', 'name', 'phone', 'email', 'stage', 'source']),
            'branch_name' => $this->branch?->name,
            'assignee_name' => $this->assignee?->name,
            'received_at' => $this->received_at->toISOString(),
            'archived_at' => $this->archived_at?->toISOString(),
            ...($request->routeIs('*.leads.show')
                ? $this->resource->only(['note', 'meta_form_id', 'meta_ad_id', 'answers'])
                : []),
        ];
    }
}
