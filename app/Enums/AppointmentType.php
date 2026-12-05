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
}
