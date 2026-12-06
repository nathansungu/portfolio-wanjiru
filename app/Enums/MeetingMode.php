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

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $m) => ['value' => $m->value, 'label' => $m->label()], self::cases());
    }
}
