<?php

namespace App\Services\Privacy;

use App\Enums\PrivacyLanguage;
use App\Models\EducationCenter;
use App\Models\PrivacyPolicy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class PrivacyService implements PrivacyContract
{
    public function settings(?EducationCenter $center): PrivacyPolicy
    {
        $policy = PrivacyPolicy::firstOrNew(['center_id' => $center?->id]);
        if (! $policy->exists) {
            $texts = [];
            foreach (PrivacyLanguage::cases() as $language) {
                $texts[$language->value] = (require resource_path("privacy/{$language->value}.php"))['texts'];
            }
            $policy->fill(['organization' => $center ? '' : 'LidPro CRM', 'texts' => $texts]);
        }

        return $policy;
    }

    public function published(?string $slug): PrivacyPolicy
    {
        if ($slug === null) {
            return $this->settings(null);
        }

        return PrivacyPolicy::where('slug', $slug)->whereHas('center', fn ($query) => $query->where('is_active', true))->firstOrFail();
    }

    public function prepare(?EducationCenter $center, array $input, bool $save): PrivacyPolicy
    {
        $policy = $this->settings($center);
        $input['slug'] = $center ? $input['slug'] : PrivacyPolicy::GLOBAL_SLUG;
        if ($policy->exists && $input['slug'] !== $policy->slug) {
            throw ValidationException::withMessages(['slug' => 'E’lon qilingan manzilni o‘zgartirib bo‘lmaydi.']);
        }
        $policy->fill($input);
        if ($save) {
            try {
                $policy->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['slug' => 'Manzil band. Sahifani yangilang yoki boshqa manzil tanlang.']);
            }
        } else {
            $policy->updated_at = now();
        }

        return $policy;
    }
}
