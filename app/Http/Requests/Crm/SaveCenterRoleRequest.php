<?php

namespace App\Http\Requests\Crm;

use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class SaveCenterRoleRequest extends ManageAccessRequest
{
    public function authorize(): bool
    {
        parent::authorize();

        if (($role = $this->route('role')) !== null) {
            $this->attributes->set('crm_role', Role::query()
                ->where('center_id', $this->route('center')->id)
                ->where('guard_name', 'web')
                ->findOrFail($role));
        }

        return true;
    }

    public function rules(): array
    {
        $unique = Rule::unique('roles', 'name')->where('center_id', $this->route('center')->id)->where('guard_name', 'web');

        if ($this->role()) {
            $unique->ignore($this->role()->id);
        }

        return [
            'name' => ['required', 'string', 'max:80', $unique],
            ...$this->permissions(),
        ];
    }

    public function role(): ?Role
    {
        return $this->attributes->get('crm_role');
    }
}
