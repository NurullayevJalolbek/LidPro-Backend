<?php

namespace App\Services\Privacy;

use App\Models\EducationCenter;
use App\Models\PrivacyPolicy;

interface PrivacyContract
{
    public function settings(?EducationCenter $center): PrivacyPolicy;

    public function published(?string $slug): PrivacyPolicy;

    public function prepare(?EducationCenter $center, array $input, bool $save): PrivacyPolicy;
}
