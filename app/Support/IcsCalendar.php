<?php

namespace App\Support;

use App\Enums\MeetingMode;
use App\Models\Appointment;

/** An iCalendar (.ics) invite, so Outlook, Apple Calendar and Google all import the booking in one tap. */
final class IcsCalendar
{
    /** `cancelled`: same UID with METHOD:CANCEL, so calendars that imported the invite remove the event. */
    public static function forAppointment(Appointment $a, bool $cancelled = false): string
    {
        $utc = fn ($t) => $t->copy()->utc()->format('Ymd\THis\Z');
        $location = $a->mode === MeetingMode::InPerson ? config('booking.venue') : $a->mode->label();

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.self::escape(config('app.name')).'//Bookings//EN',
            'CALSCALE:GREGORIAN',
            $cancelled ? 'METHOD:CANCEL' : 'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:appointment-'.$a->id.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'SEQUENCE:'.($cancelled ? 1 : 0),
            'DTSTAMP:'.$utc(now()),
            'DTSTART:'.$utc($a->starts_at),
            'DTEND:'.$utc($a->endsAt()),
            'SUMMARY:'.self::escape($a->type->label().' with Wanjiru Kamau, CPA(K)'),
            'LOCATION:'.self::escape($location),
            'DESCRIPTION:'.self::escape($a->type->label().' ('.$a->duration_minutes.' min, '.$a->mode->label().'). Manage or cancel it from your account at '.url('/').'.'),
            $cancelled ? 'STATUS:CANCELLED' : 'STATUS:CONFIRMED',
            ...($cancelled ? [] : [
                'BEGIN:VALARM',
                'TRIGGER:-PT1H',
                'ACTION:DISPLAY',
                'DESCRIPTION:Reminder',
                'END:VALARM',
            ]),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    private static function escape(string $text): string
    {
        return strtr($text, ['\\' => '\\\\', ';' => '\;', ',' => '\,', "\r\n" => '\n', "\n" => '\n']);
    }

    /** RFC 5545: lines longer than 75 octets continue on the next line after a space. */
    private static function fold(string $line): string
    {
        return rtrim(chunk_split($line, 74, "\r\n "), "\r\n ");
    }
}
