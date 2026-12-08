<?php

namespace App\Http\Requests\Crm;

use App\Enums\RoleType;
use Closure;
use Illuminate\Support\Str;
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
            'name' => ['bail', 'required', 'string', 'max:80', function (string $attribute, string $value, Closure $fail): void {
                if (in_array(Str::lower(trim($value)), RoleType::reservedNames(), true)) {
                    $fail('Bu nom tizim roli uchun band.');
                }
            }, $unique],
            ...$this->permissions(),
        ];
    }

    public function role(): ?Role
    {
        return $this->attributes->get('crm_role');
    }
}
