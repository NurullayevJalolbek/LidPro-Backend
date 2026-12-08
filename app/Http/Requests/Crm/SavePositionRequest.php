<?php

namespace App\Http\Requests\Crm;

use App\Enums\PositionType;
use Illuminate\Validation\Rule;

class SavePositionRequest extends ManageAccessRequest
{
    public function rules(): array
    {
        $name = Rule::unique('positions')->where('center_id', $this->route('center')->id);
        if ($this->route('position') !== null) {
            $name->ignore((int) $this->route('position'));
        }

        return [
            'name' => ['required', 'string', 'max:255', $name],
            'type' => ['required', Rule::enum(PositionType::class)],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Bu nomdagi lavozim mavjud.'];
    }
}
