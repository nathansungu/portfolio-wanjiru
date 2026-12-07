import { Form, Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { update, window as bookingWindow } from '@/routes/admin/availability';
import { destroy, store } from '@/routes/admin/availability/blocked';
import type { AvailabilityRule, BlockedDate } from '@/types/booking';

const hour = (h: number) => `${String(h).padStart(2, '0')}:00`;
const range = (from: number, to: number) =>
    Array.from({ length: to - from + 1 }, (_, i) => from + i);

export default function AvailabilityEdit({
    rules,
    blocked,
    lunchHour,
    windowDays,
    windowOptions,
}: {
    rules: AvailabilityRule[];
    blocked: BlockedDate[];
    lunchHour: number;
    windowDays: number;
    windowOptions: number[];
}) {
    const windowForm = useForm({ days: windowDays });

    const form = useForm({
        days: rules.map((r) => ({
            day_of_week: r.dayOfWeek,
            enabled: r.enabled,
            start_hour: r.startHour,
            end_hour: r.endHour,
        })),
    });

    const setDay = (
        i: number,
        patch: Partial<(typeof form.data.days)[number]>,
    ) =>
        form.setData(
            'days',
            form.data.days.map((d, k) => (k === i ? { ...d, ...patch } : d)),
        );

    const errors = form.errors as Record<string, string>;

    return (
        <>
            <Head title="Booking hours" />
            <h1 className="mb-4 text-3xl">Booking hours</h1>

            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    windowForm.put(bookingWindow().url, {
                        preserveScroll: true,
                    });
                }}
                className="mb-8 grid gap-3 rounded border bg-card p-5"
            >
                <h2 className="text-xl">How far ahead clients can book</h2>
                <p className="max-w-prose text-sm text-muted-foreground">
                    The booking page shows the next three weeks as quick picks
                    and a calendar for later dates up to this limit. Keep your
                    blocked dates (leave, travel, public holidays) up to date
                    this far ahead.
                </p>
                <div className="flex flex-wrap items-center gap-3">
                    <NativeSelect
                        aria-label="Booking window"
                        className="w-44"
                        value={windowForm.data.days}
                        onChange={(e) =>
                            windowForm.setData('days', Number(e.target.value))
                        }
                    >
                        {windowOptions.map((d) => (
                            <option key={d} value={d}>
                                {d} days (about {Math.round(d / 30)}{' '}
                                {Math.round(d / 30) === 1 ? 'month' : 'months'})
                            </option>
                        ))}
                    </NativeSelect>
                    <Button
                        disabled={
                            windowForm.processing ||
                            windowForm.data.days === windowDays
                        }
                    >
                        Save
                    </Button>
                </div>
                <InputError message={windowForm.errors.days} />
            </form>

            <div className="grid gap-8 lg:grid-cols-2">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put(update().url, { preserveScroll: true });
                    }}
                    className="grid content-start gap-3 rounded border bg-card p-5"
                >
                    <h2 className="text-xl">Weekly hours</h2>
                    {form.data.days.map((d, i) => (
                        <div key={d.day_of_week} className="grid gap-1">
                            <div className="flex flex-wrap items-center gap-3">
                                <label className="flex w-32 items-center gap-2 text-sm font-semibold">
                                    <input
                                        type="checkbox"
                                        checked={d.enabled}
                                        onChange={(e) =>
                                            setDay(i, {
                                                enabled: e.target.checked,
                                            })
                                        }
                                    />
                                    {rules[i].label}
                                </label>
                                <NativeSelect
                                    aria-label={`${rules[i].label} start`}
                                    className="w-28"
                                    disabled={!d.enabled}
                                    value={d.start_hour}
                                    onChange={(e) =>
                                        setDay(i, {
                                            start_hour: Number(e.target.value),
                                        })
                                    }
                                >
                                    {range(6, 20).map((h) => (
                                        <option key={h} value={h}>
                                            {hour(h)}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <span>to</span>
                                <NativeSelect
                                    aria-label={`${rules[i].label} end`}
                                    className="w-28"
                                    disabled={!d.enabled}
                                    value={d.end_hour}
                                    onChange={(e) =>
                                        setDay(i, {
                                            end_hour: Number(e.target.value),
                                        })
                                    }
                                >
                                    {range(7, 21).map((h) => (
                                        <option key={h} value={h}>
                                            {hour(h)}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </div>
                            <InputError
                                message={
                                    errors[`days.${i}.end_hour`] ??
                                    errors[`days.${i}.start_hour`]
                                }
                            />
                        </div>
                    ))}
                    <p className="text-sm text-muted-foreground">
                        {hour(lunchHour)} is never offered (lunch).
                    </p>
                    <Button
                        disabled={form.processing}
                        className="justify-self-start"
                    >
                        Save hours
                    </Button>
                </form>

                <div className="grid content-start gap-3 rounded border bg-card p-5">
                    <h2 className="text-xl">Block a date</h2>
                    <Form
                        {...store.form()}
                        resetOnSuccess
                        className="grid gap-3"
                    >
                        {({ processing, errors: e }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="date">Date</Label>
                                    <Input
                                        id="date"
                                        type="date"
                                        name="date"
                                        required
                                    />
                                    <InputError message={e.date} />
                                </div>
                                <Button
                                    disabled={processing}
                                    className="justify-self-start"
                                >
                                    Block date
                                </Button>
                            </>
                        )}
                    </Form>

                    <h3 className="mt-2 text-lg">Blocked dates</h3>
                    {blocked.length === 0 ? (
                        <p className="text-muted-foreground">
                            No blocked dates.
                        </p>
                    ) : (
                        <ul className="divide-y">
                            {blocked.map((b) => (
                                <li
                                    key={b.id}
                                    className="flex items-center justify-between py-2"
                                >
                                    <span>{b.label}</span>
                                    <Button asChild variant="outline" size="sm">
                                        <Link
                                            href={destroy(b.id)}
                                            as="button"
                                            preserveScroll
                                        >
                                            Unblock
                                        </Link>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}
