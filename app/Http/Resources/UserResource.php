<?php

namespace App\Http\Resources;

use App\Enums\Panel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array{id: int, name: string, username: string, email: string, role: string|null, panel: string, client_id: int|null} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'role' => $this->role_slug?->value,
            'panel' => Panel::forRole($this->role_slug)->value,
            'client_id' => $this->client_id,
        ];
    }
}
