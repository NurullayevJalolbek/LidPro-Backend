<?php

namespace App\Http\Requests\Crm;

use App\Enums\CenterPermission;
use App\Models\Branch;
use App\Scopes\BranchScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $center = $this->route('center');
        $branch = $this->route('branch');
        Gate::authorize('access', [$center, $branch === null ? CenterPermission::CreateBranch : CenterPermission::EditBranch]);

        if ($branch !== null) {
            $this->attributes->set('crm_branch', BranchScope::apply(Branch::query(), $center, $this->user(), 'id')->findOrFail($branch));
        }

        return true;
    }

    public function rules(): array
    {
        $owner = $this->route('center')->isOwnedBy($this->user());

        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => $owner ? ['sometimes', 'boolean'] : ['missing'],
        ];
    }

    public function branch(): Branch
    {
        return $this->attributes->get('crm_branch');
    }
}
