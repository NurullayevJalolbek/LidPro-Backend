<?php

namespace App\Services\Leads;

final class MetaGraphException extends MetaLeadException
{
    public function __construct(public readonly int $providerCode, int $httpStatus)
    {
        parent::__construct(match ($providerCode) {
            190 => 'Meta token eskirgan yoki bekor qilingan.',
            10, 200, 294 => 'Meta ruxsatlarini va Leads Access sozlamasini tekshiring.',
            100 => 'Meta obyektini yoki unga kirish huquqini tekshiring (100).',
            default => "Meta so‘rovni qabul qilmadi (HTTP $httpStatus, kod $providerCode).",
        });
    }
}
