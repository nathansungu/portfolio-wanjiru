<?php

namespace App\Enums;

enum MeetingMode: string
{
    case InPerson = 'in_person';
    case Phone = 'phone';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::InPerson => 'In person',
            self::Phone => 'Phone call',
            self::Video => 'Video call',
        };
    }
}
