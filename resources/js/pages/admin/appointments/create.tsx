import { Head, Link, useForm } from '@inertiajs/react';
import { ClientSearch } from '@/components/admin/client-search';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { localPhone } from '@/lib/format';
import { index, store } from '@/routes/admin/appointments';
import type {
    AppointmentTypeOption,
    AvailabilityRule,
    MeetingModeOption,
} from '@/types/booking';
import type { ClientOption } from '@/types/shop';

/** Hours offered in the picker. The server accepts any future whole hour. */
const HOURS = Array.from({ length: 16 }, (_, i) => i + 6); // 06:00–21:00

const pad = (h: number) => `${String(h).padStart(2, '0')}:00`;

export default function CreateAppointment({
    clients,
    types,
    modes,
    venue,
    today,
    maxDate,
    booked,
    blockedDates,
    rules,
    lunchHour,
    selectedClientId,
}: {
    clients: ClientOption[];
    selectedClientId: number | null;
    types: AppointmentTypeOption[];
    modes: MeetingModeOption[];
    venue: string;
    today: string;
    maxDate: string;
    booked: string[];
    blockedDates: string[];
    rules: AvailabilityRule[];
    lunchHour: number;
}) {
    const form = useForm({
        user_id: selectedClientId ? String(selectedClientId) : '',
        phone: '',
        type: types[0]?.value ?? '',
        mode: modes[0]?.value ?? 'in_person',
        date: '',
        time: '',
        notes: '',
        wants_reminders: true,
    });

    const { date } = form.data;
    const taken = new Set(booked);
    const blocked = date !== '' && blockedDates.includes(date);
    const rule = date
        ? rules.find((r) => r.dayOfWeek === new Date(`${date}T00:00`).getDay())
        : undefined;
    const nowHour = new Date().getHours();

    const hourInfo = (h: number): { disabled: boolean; note: string } => {
        if (taken.has(`${date} ${pad(h)}`)) {
            return { disabled: true, note: 'booked' };
        }

        if (date === today && h <= nowHour) {
            return { disabled: true, note: 'past' };
        }

        if (blocked || !rule?.enabled) {
            return { disabled: false, note: 'day off' };
        }

        if (h === lunchHour) {
            return { disabled: false, note: 'lunch' };
        }

        if (h < rule.startHour || h >= rule.endHour) {
            return { disabled: false, note: 'outside working hours' };
        }

        return { disabled: false, note: '' };
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url);
    };

    return (
        <>
            <Head title="New appointment" />
            <p className="mb-3">
                <Link
                    href={index()}
                    className="text-brand-strong underline underline-offset-4"
                >
                    Back to appointments
                </Link>
            </p>
            <h1 className="mb-1 text-3xl">New appointment</h1>
            <p className="mb-5 text-muted-foreground">
                Book a client in, for example over the phone. They get the same
                confirmation email, calendar invite and reminders as an online
                booking, and can cancel from their account.
            </p>

            <form onSubmit={submit} className="grid max-w-160 gap-5">
                <ClientSearch
                    clients={clients}
                    value={form.data.user_id}
                    error={form.errors.user_id}
                    onChange={(id, client) =>
                        form.setData((d) => ({
                            ...d,
                            user_id: id,
                            phone: d.phone || localPhone(client?.phone),
                        }))
                    }
                />

                <section className="grid gap-4 rounded border bg-card p-5">
                    <h2 className="text-lg">Appointment</h2>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="type">Type</Label>
                            <NativeSelect
                                id="type"
                                value={form.data.type}
                                onChange={(e) =>
                                    form.setData('type', e.target.value)
                                }
                            >
                                {types.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label} ({t.duration} min)
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={form.errors.type} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="mode">How</Label>
                            <NativeSelect
                                id="mode"
                                value={form.data.mode}
                                onChange={(e) =>
                                    form.setData('mode', e.target.value)
                                }
                            >
                                {modes.map((m) => (
                                    <option key={m.value} value={m.value}>
                                        {m.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={form.errors.mode} />
                        </div>
                    </div>
                    {form.data.mode === 'in_person' && (
                        <p className="-mt-2 text-sm text-muted-foreground">
                            Venue: {venue}
                        </p>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="date">Date</Label>
                            <Input
                                id="date"
                                type="date"
                                min={today}
                                max={maxDate}
                                value={date}
                                onChange={(e) =>
                                    form.setData((d) => ({
                                        ...d,
                                        date: e.target.value,
                                        time: '',
                                    }))
                                }
                            />
                            <InputError message={form.errors.date} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="time">Time</Label>
                            <NativeSelect
                                id="time"
                                value={form.data.time}
                                disabled={date === ''}
                                onChange={(e) =>
                                    form.setData('time', e.target.value)
                                }
                            >
                                <option value="">
                                    {date === ''
                                        ? 'Pick a date first'
                                        : 'Choose a time'}
                                </option>
                                {date !== '' &&
                                    HOURS.map((h) => {
                                        const info = hourInfo(h);

                                        return (
                                            <option
                                                key={h}
                                                value={pad(h)}
                                                disabled={info.disabled}
                                            >
                                                {pad(h)}
                                                {info.note
                                                    ? ` (${info.note})`
                                                    : ''}
                                            </option>
                                        );
                                    })}
                            </NativeSelect>
                            <InputError message={form.errors.time} />
                        </div>
                    </div>
                    {blocked && (
                        <p className="-mt-2 text-sm text-muted-foreground">
                            You blocked this date for online booking. You can
                            still book someone in yourself.
                        </p>
                    )}

                    <div className="grid gap-2 sm:max-w-1/2">
                        <Label htmlFor="phone">
                            Client phone{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="phone"
                            type="tel"
                            inputMode="tel"
                            placeholder="0712 345 678"
                            value={form.data.phone}
                            onChange={(e) =>
                                form.setData('phone', e.target.value)
                            }
                        />
                        <InputError message={form.errors.phone} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="notes">
                            Notes{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional, what the meeting is about)
                            </span>
                        </Label>
                        <Textarea
                            id="notes"
                            rows={3}
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                        <InputError message={form.errors.notes} />
                    </div>

                    <label className="flex items-center gap-3 text-sm">
                        <Checkbox
                            checked={form.data.wants_reminders}
                            onCheckedChange={(v) =>
                                form.setData('wants_reminders', v === true)
                            }
                        />
                        Email the client reminders 24 hours and 1 hour before
                    </label>
                </section>

                <div className="flex gap-3">
                    <Button
                        type="submit"
                        variant="brand"
                        disabled={form.processing || form.data.user_id === ''}
                    >
                        {form.processing && <Spinner />}
                        Book and email client
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={index()}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
