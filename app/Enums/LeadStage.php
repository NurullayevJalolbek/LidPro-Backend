<?php

namespace App\Enums;

enum LeadStage: string
{
    case Inbox = 'inbox';
    case Contact = 'contact';
    case FollowUp = 'follow_up';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Inbox => 'Yangi lidlar',
            self::Contact => 'Aloqa boshlandi',
            self::FollowUp => 'Qayta aloqa',
            self::Won => 'Muvaffaqiyatli',
            self::Lost => 'Yakunlangan',
        };
    }
}
