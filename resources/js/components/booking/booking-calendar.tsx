import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { BookingDay } from '@/types/booking';

const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

/** 'YYYY-MM' of a 'YYYY-MM-DD' date. */
const monthOf = (date: string) => date.slice(0, 7);

/** The month after/before 'YYYY-MM'. */
function shiftMonth(month: string, by: number): string {
    const [y, m] = month.split('-').map(Number);
    const d = new Date(Date.UTC(y, m - 1 + by, 1));

    return `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, '0')}`;
}

/** Every date of a month as 'YYYY-MM-DD', plus how many blank cells precede the 1st (weeks start Monday). */
function monthGrid(month: string): { lead: number; dates: string[] } {
    const [y, m] = month.split('-').map(Number);
    const first = new Date(Date.UTC(y, m - 1, 1));
    const length = new Date(Date.UTC(y, m, 0)).getUTCDate();

    return {
        lead: (first.getUTCDay() + 6) % 7,
        dates: Array.from(
            { length },
            (_, i) => `${month}-${String(i + 1).padStart(2, '0')}`,
        ),
    };
}

const monthTitle = (month: string) =>
    new Date(`${month}-01T00:00:00Z`).toLocaleDateString('en-GB', {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    });

/**
 * Month view of the bookable window for dates beyond the quick-pick chips.
 * `days` is the server's list (AvailabilityService::days), so a date is
 * clickable only when it is in the window and still has a free hour; the
 * server checks again when the booking is made.
 */
export function BookingCalendar({
    days,
    selected,
    initialMonth,
    onPick,
}: {
    days: BookingDay[];
    selected: string | null;
    initialMonth: string;
    onPick: (date: string) => void;
}) {
    const byDate = new Map(days.map((d) => [d.date, d]));
    const firstMonth = monthOf(days[0].date);
    const lastMonth = monthOf(days[days.length - 1].date);
    const [month, setMonth] = useState(initialMonth);
    const { lead, dates } = monthGrid(month);

    return (
        <div className="w-full max-w-sm rounded-lg border bg-card p-3">
            <div className="mb-2 flex items-center justify-between">
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    disabled={month <= firstMonth}
                    onClick={() => setMonth(shiftMonth(month, -1))}
                    aria-label="Previous month"
                >
                    <ChevronLeft />
                </Button>
                <p className="font-semibold" aria-live="polite">
                    {monthTitle(month)}
                </p>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    disabled={month >= lastMonth}
                    onClick={() => setMonth(shiftMonth(month, 1))}
                    aria-label="Next month"
                >
                    <ChevronRight />
                </Button>
            </div>

            <div className="grid grid-cols-7 gap-1 text-center text-sm">
                {WEEKDAYS.map((w) => (
                    <span
                        key={w}
                        aria-hidden
                        className="pb-1 text-xs text-muted-foreground"
                    >
                        {w}
                    </span>
                ))}
                {Array.from({ length: lead }, (_, i) => (
                    <span key={`lead-${i}`} />
                ))}
                {dates.map((date) => {
                    const day = byDate.get(date);
                    const open = day?.hasFree ?? false;
                    const isSelected = selected === date;

                    return (
                        <button
                            key={date}
                            type="button"
                            disabled={!open}
                            onClick={() => onPick(date)}
                            aria-pressed={isSelected}
                            aria-label={
                                day
                                    ? `${day.label}${open ? '' : ', fully booked or unavailable'}`
                                    : undefined
                            }
                            className={cn(
                                'grid aspect-square place-items-center rounded-md transition-colors',
                                open
                                    ? 'border bg-background hover:border-primary'
                                    : 'cursor-not-allowed text-muted-foreground/40',
                                day && !open && 'line-through',
                                isSelected &&
                                    'border-primary bg-primary text-primary-foreground hover:border-primary',
                            )}
                        >
                            {Number(date.slice(8))}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
