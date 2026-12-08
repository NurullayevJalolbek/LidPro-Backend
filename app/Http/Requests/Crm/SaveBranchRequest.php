<?php

namespace App\Http\Requests\Crm;

use App\Enums\CenterPermission;
use App\Http\Requests\Crm\Concerns\ValidatesCoordinates;
use App\Models\Branch;
use App\Scopes\BranchScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveBranchRequest extends FormRequest
{
    use ValidatesCoordinates;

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

    public function after(): array
    {
        return [$this->validateCoordinatePresence(...)];
    }

    public function rules(): array
    {
        $center = $this->route('center');
        $owner = $center->isOwnedBy($this->user());

        return [
            ...$this->coordinateRules(),
            'company_id' => [
                ...($this->route('branch') === null ? [] : ['sometimes']),
                'required', 'integer', Rule::exists('companies', 'id')->where('center_id', $center->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => $owner ? ['sometimes', 'boolean'] : ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_id.required' => 'Kompaniyani tanlang.',
            'company_id.exists' => 'Tanlangan kompaniya shu markazga tegishli bo‘lishi kerak.',
        ];
    }

    public function branch(): Branch
    {
        return $this->attributes->get('crm_branch');
    }
}
