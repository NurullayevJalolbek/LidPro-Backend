<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminCenterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'owner' => $this->owner?->name,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'branches_count' => $this->branches_count,
            'members_count' => $this->members_count,
            'branches' => $this->whenLoaded('branches', fn () => $this->branches->map->only(['id', 'name', 'is_active'])),
        ];
    }
}
