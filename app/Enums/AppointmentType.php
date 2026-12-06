<?php

namespace App\Enums;

enum AppointmentType: string
{
    case IntroCall = 'intro';
    case TaxReview = 'tax-review';
    case AuditReadiness = 'audit-readiness';
    case Advisory = 'advisory';

    public function label(): string
    {
        return match ($this) {
            self::IntroCall => 'Free intro call',
            self::TaxReview => 'Tax review',
            self::AuditReadiness => 'Audit readiness',
            self::Advisory => 'Advisory session',
        };
    }

    public function durationMinutes(): int
    {
        return $this === self::IntroCall ? 30 : 60;
    }

    /** @return list<array{value: string, label: string, duration: int}> */
    public static function options(): array
    {
        return array_map(fn (self $t) => [
            'value' => $t->value,
            'label' => $t->label(),
            'duration' => $t->durationMinutes(),
        ], self::cases());
    }
}
