<?php

namespace App\Enums;

enum LeadSource: string
{
    case Manual = 'manual';
    case Meta = 'meta';
    case Facebook = 'facebook';
    case Instagram = 'instagram';

    public static function fromMeta(mixed $platform): self
    {
        return match ($platform) {
            'fb', 'facebook' => self::Facebook,
            'ig', 'instagram' => self::Instagram,
            default => self::Meta,
        };
    }
}
