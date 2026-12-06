<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::InReview => 'In review',
            self::InProgress => 'In progress',
            self::Completed => 'Completed',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Completed;
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
