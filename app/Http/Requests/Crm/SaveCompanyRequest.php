<?php

namespace App\Http\Requests\Crm;

use App\Enums\CenterPermission;
use App\Http\Requests\Crm\Concerns\ValidatesCoordinates;
use App\Models\Company;
use App\Models\Region;
use App\Rules\CrmImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCompanyRequest extends FormRequest
{
    use ValidatesCoordinates;

    public function authorize(): bool
    {
        $center = $this->route('center');
        Gate::authorize('access', [$center, CenterPermission::ManageCompanies]);

        if ($id = $this->route('company')) {
            $this->attributes->set('company', $center->companies()->findOrFail($id));
        }

        return true;
    }

    public function company(): ?Company
    {
        return $this->attributes->get('company');
    }

    public function after(): array
    {
        return [
            $this->validateCoordinatePresence(...),
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['region_id', 'locality_id'])) {
                    return;
                }

                if ($this->has('region_id') !== $this->has('locality_id')) {
                    $validator->errors()->add('locality_id', 'Viloyat va shahar yoki tumanni birga yuboring.');

                    return;
                }

                $regionId = $this->input('region_id');
                $localityId = $this->input('locality_id');
                if ($localityId === null) {
                    return;
                }

                $locality = Region::query()->with('parent:id,region_id')->find($localityId);
                if ($regionId === null || ! $locality || ! in_array((int) $regionId, [$locality->region_id, $locality->parent?->region_id], true)) {
                    $validator->errors()->add('locality_id', 'Tanlangan shahar yoki tuman shu viloyatga tegishli bo‘lishi kerak.');
                }
            },
        ];
    }

    public function rules(): array
    {
        $taxId = Rule::unique('companies')->where('center_id', $this->route('center')->id);
        if ($company = $this->company()) {
            $taxId->ignore($company);
        }

        return [
            ...$this->coordinateRules(),
            'logo' => ['bail', 'nullable', 'string', 'max:'.CrmImage::MAX_LENGTH, new CrmImage],
            'name' => ['required', 'string', 'max:255'],
            'director_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'second_phone' => ['nullable', 'string', 'max:32'],
            'region_id' => ['sometimes', 'nullable', 'integer', Rule::exists('regions', 'id')->whereNull('region_id')],
            'locality_id' => ['sometimes', 'nullable', 'integer', Rule::exists('regions', 'id')->whereNotNull('region_id')],
            'region' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'regex:/^\d{9}$/', $taxId],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],
            'activity_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],
            'account_number' => ['nullable', 'string', 'regex:/^\d{20}$/'],
            'passport_series' => ['nullable', 'string', 'max:10', 'alpha_dash:ascii'],
            'passport_number' => ['nullable', 'string', 'max:20', 'alpha_dash:ascii'],
            'passport_issued_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'passport_issuer' => ['nullable', 'string', 'max:255'],
            'director_address' => ['nullable', 'string', 'max:255'],
            'director_birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
