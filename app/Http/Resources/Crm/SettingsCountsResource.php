<?php

namespace App\Http\Resources\Crm;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SettingsCountsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'members' => $this->resource['members'],
            'branches' => $this->resource['branches'],
        ];
    }
}
