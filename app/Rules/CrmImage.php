<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CrmImage implements ValidationRule
{
    public const MAX_LENGTH = 90000;

    private const MAX_DIMENSION = 512;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('#^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=]+)$#D', $value, $matches)) {
            $fail('PNG, JPEG yoki WebP rasm tanlang.');

            return;
        }

        $bytes = base64_decode($matches[2], true);
        $image = $bytes !== false ? @getimagesizefromstring($bytes) : false;
        if ($image === false || $image['mime'] !== $matches[1] || $image[0] > self::MAX_DIMENSION || $image[1] > self::MAX_DIMENSION) {
            $fail('Rasm formati noto‘g‘ri yoki o‘lchami 512 pikseldan katta.');
        }
    }
}
