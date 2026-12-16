<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrivacyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'organization' => $this->organization,
            'slug' => $this->center_id ? $this->slug : null,
            'phone' => $this->phone,
            'email' => $this->email,
            'texts' => $this->texts,
        ];
    }
}
