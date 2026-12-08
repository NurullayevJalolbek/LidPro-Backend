<?php

namespace App\Http\Resources\Crm;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CenterMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $staff = $this->relationLoaded('staffProfiles') ? $this->staffProfiles->first() : null;
        $center = $request->route('center');

        return [
            'id' => $this->id,
            'name' => $staff?->name ?? $this->name,
            'login' => $this->login,
            'phone' => $staff ? ($staff->phone ?: null) : $this->phone,
            'is_active' => $this->is_active && ($staff?->is_active ?? (bool) ($this->pivot?->is_active ?? true)),
            'position' => $staff?->positionRecord?->name ?? $staff?->position,
            'position_id' => $staff?->position_id,
            'hired_at' => $staff?->hired_at?->toDateString(),
            'note' => $staff?->note,
            'avatar' => $staff?->avatar,
            'company_ids' => $staff?->companies->modelKeys() ?? [],
            'can_manage_credentials' => $this->resource->canManageCredentialsFor($center),
            'role_ids' => $this->relationLoaded('roles') ? $this->roles->modelKeys() : [],
            'permissions' => $this->relationLoaded('permissions') ? $this->permissions->pluck('name')->all() : [],
            'branch_ids' => $this->relationLoaded('branchAssignments') ? $this->branchAssignments->pluck('branch_id')->all() : [],
        ];
    }
}
