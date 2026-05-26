<?php

namespace App\Enums;

enum ReminderChannel: string
{
    case InApp = 'in_app';
    case Email = 'email';
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';

    public function label(): string
    {
        return match ($this) {
            self::InApp => 'In-app',
            self::Email => 'Email',
            self::Whatsapp => 'WhatsApp',
            self::Sms => 'SMS',
        };
    }
}
