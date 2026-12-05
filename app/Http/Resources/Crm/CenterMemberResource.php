<?php

namespace App\Http\Resources\Crm;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CenterMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'login' => $this->login,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'role_ids' => $this->relationLoaded('roles') ? $this->roles->modelKeys() : [],
            'permissions' => $this->relationLoaded('permissions') ? $this->permissions->pluck('name')->all() : [],
            'branch_ids' => $this->relationLoaded('branchAssignments') ? $this->branchAssignments->pluck('branch_id')->all() : [],
        ];
    }
}
