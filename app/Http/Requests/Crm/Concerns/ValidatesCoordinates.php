<?php

namespace App\Http\Requests\Crm\Concerns;

use Illuminate\Validation\Validator;

trait ValidatesCoordinates
{
    protected function coordinateRules(): array
    {
        return [
            'latitude' => ['required_with:longitude', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_with:latitude', 'nullable', 'numeric', 'between:-180,180'],
        ];
    }

    protected function validateCoordinatePresence(Validator $validator): void
    {
        if ($this->has('latitude') !== $this->has('longitude')) {
            $missing = $this->has('latitude') ? 'longitude' : 'latitude';
            if (! $validator->errors()->has($missing)) {
                $validator->errors()->add($missing, 'Kenglik va uzunlikni birga yuboring.');
            }
        }
    }
}
