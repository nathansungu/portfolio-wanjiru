import { Seo } from '@/components/site/seo';
import { Link, router, usePage } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import { useState } from 'react';
import { BookingCalendar } from '@/components/booking/booking-calendar';
import InputError from '@/components/input-error';
import { Section } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { useContact } from '@/lib/contact';
import { cn } from '@/lib/utils';
import { book, contact } from '@/routes';
import { store } from '@/routes/book';
import type {
    AppointmentTypeOption,
    BookingDay,
    BookingSlot,
    MeetingModeOption,
} from '@/types/booking';

type Props = {
    types: AppointmentTypeOption[];
    modes: MeetingModeOption[];
    venue: string;
    days: BookingDay[];
    selectedDate: string | null;
    slots: BookingSlot[];
};

const STEPS = ['Service', 'Date and time', 'Details', 'Review'];

/** The first three weeks are quick-pick chips; later dates are in the calendar. */
const QUICK_DAYS = 21;

const choiceButton =
    'min-h-11 rounded border bg-card px-3 py-2 text-sm disabled:cursor-not-allowed disabled:line-through disabled:opacity-40';
const choiceOn = 'border-primary bg-primary text-primary-foreground';

export default function Book({
    types,
    modes,
    venue,
    days,
    selectedDate,
    slots,
}: Props) {
    // `auth.user` is null for guests at runtime, even though the shared type says otherwise.
    const user = (
        usePage().props.auth as {
            user: { name: string; email: string } | null;
        }
    ).user;

    const [step, setStep] = useState(1);
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [data, setData] = useState({
        type: '',
        mode: 'in_person',
        time: '',
        name: user?.name ?? '',
        email: user?.email ?? '',
        phone: '',
        notes: '',
        wants_reminders: true,
    });

    const set = <K extends keyof typeof data>(k: K, v: (typeof data)[K]) =>
        setData((d) => ({ ...d, [k]: v }));

    const type = types.find((t) => t.value === data.type);
    const mode = modes.find((m) => m.value === data.mode);
    const day = days.find((d) => d.date === selectedDate);
    const { whatsapp } = useContact();

    const quickDays = days.slice(0, QUICK_DAYS);
    const laterDays = days.slice(QUICK_DAYS);
    const pickedLater =
        !!selectedDate && laterDays.some((d) => d.date === selectedDate);
    // Open when arriving with a later date already chosen (e.g. ?date=...).
    const [showCalendar, setShowCalendar] = useState(pickedLater);

    const pickDate = (date: string) => {
        set('time', '');
        router.get(
            book().url,
            { date },
            {
                only: ['slots', 'selectedDate'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const goDetails = () => {
        if (!selectedDate || !data.time) {
            setErrors({ time: 'Choose a date and a time.' });

            return;
        }

        setErrors({});
        setStep(3);
    };

    const goReview = () => {
        const next: Record<string, string> = {};

        if (!data.name.trim()) {
            next.name = 'Enter your name.';
        }

        if (!user && !/\S+@\S+\.\S+/.test(data.email)) {
            next.email = 'Enter a valid email address.';
        }

        setErrors(next);

        if (Object.keys(next).length === 0) {
            setStep(4);
        }
    };

    const confirm = () => {
        router.post(
            store().url,
            { ...data, date: selectedDate },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (e) => {
                    setErrors(e);

                    if (e.time || e.date) {
                        setStep(2);
                    } else if (e.name || e.email || e.phone) {
                        setStep(3);
                    }
                },
            },
        );
    };

    return (
        <>
            <Seo />
            <Section>
                <h1 className="mb-2 text-4xl">Book a consultation</h1>
                <p className="mb-5 max-w-prose text-muted-foreground">
                    Start with a free 30-minute intro call, or book a longer
                    session if you already know what you need. Meet in person in
                    Westlands, by phone or by video.
                </p>

                <ol
                    className="mb-6 flex flex-wrap gap-1.5"
                    aria-label="Progress"
                >
                    {STEPS.map((s, i) => (
                        <li
                            key={s}
                            aria-current={step === i + 1 ? 'step' : undefined}
                            className={cn(
                                'rounded-full bg-muted px-3 py-1 text-sm',
                                step === i + 1 &&
                                    'bg-primary text-primary-foreground',
                            )}
                        >
                            {s}
                        </li>
                    ))}
                </ol>

                {step === 1 && (
                    <div>
                        <ol
                            aria-label="What happens next"
                            className="mb-6 grid gap-3 rounded-xl border bg-card p-4 text-sm sm:grid-cols-3"
                        >
                            {[
                                [
                                    'Pick a time',
                                    'Choose the session and a free slot. Times are East Africa Time.',
                                ],
                                [
                                    'Get a confirmation',
                                    'An email with the details and a calendar invite arrives straight away.',
                                ],
                                [
                                    'Meet',
                                    'You get reminders 24 hours and 1 hour before. Cancel from your account any time.',
                                ],
                            ].map(([title, text], i) => (
                                <li key={title} className="flex gap-3">
                                    <span className="grid size-7 shrink-0 place-items-center rounded-full bg-primary text-xs font-bold text-primary-foreground">
                                        {i + 1}
                                    </span>
                                    <span>
                                        <b className="block">{title}</b>
                                        <span className="text-muted-foreground">
                                            {text}
                                        </span>
                                    </span>
                                </li>
                            ))}
                        </ol>
                        <h2 className="mb-3 text-2xl">What do you need?</h2>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {types.map((t) => (
                                <button
                                    key={t.value}
                                    type="button"
                                    onClick={() => {
                                        set('type', t.value);
                                        setStep(2);
                                    }}
                                    className={cn(
                                        'card-interactive rounded border border-l-[5px] border-l-brand-strong bg-card p-4 text-left hover:border-l-brand',
                                        data.type === t.value &&
                                            'ring-2 ring-ring',
                                    )}
                                >
                                    <h3 className="text-xl">{t.label}</h3>
                                    <p className="text-muted-foreground">
                                        {t.duration} minutes
                                    </p>
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                {step === 2 && (
                    <div>
                        <h2 className="mb-1 text-2xl">Pick a date and time</h2>
                        <p className="mb-4 text-sm text-muted-foreground">
                            Times are East Africa Time (EAT). Crossed-out times
                            are taken.
                        </p>

                        <div className="flex flex-wrap gap-2">
                            {quickDays.map((d) => (
                                <button
                                    key={d.date}
                                    type="button"
                                    disabled={!d.hasFree}
                                    onClick={() => pickDate(d.date)}
                                    className={cn(
                                        choiceButton,
                                        selectedDate === d.date && choiceOn,
                                    )}
                                >
                                    {d.label}
                                </button>
                            ))}
                            {laterDays.length > 0 && (
                                <button
                                    type="button"
                                    onClick={() => setShowCalendar((v) => !v)}
                                    aria-expanded={showCalendar}
                                    className={cn(
                                        choiceButton,
                                        'inline-flex items-center gap-2',
                                        pickedLater && choiceOn,
                                    )}
                                >
                                    <CalendarDays className="size-4" />
                                    {pickedLater && day
                                        ? day.label
                                        : 'Pick a later date…'}
                                </button>
                            )}
                        </div>

                        {showCalendar && laterDays.length > 0 && (
                            <div className="mt-4 grid gap-2">
                                <BookingCalendar
                                    days={days}
                                    selected={selectedDate}
                                    initialMonth={(pickedLater && selectedDate
                                        ? selectedDate
                                        : laterDays[0].date
                                    ).slice(0, 7)}
                                    onPick={pickDate}
                                />
                                <p className="text-sm text-muted-foreground">
                                    Need a date after{' '}
                                    {days[days.length - 1].label}?{' '}
                                    <Link
                                        href={contact()}
                                        className="text-brand-strong underline underline-offset-2"
                                    >
                                        Contact me
                                    </Link>{' '}
                                    or{' '}
                                    <a
                                        href={whatsapp}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="text-brand-strong underline underline-offset-2"
                                    >
                                        message me on WhatsApp
                                    </a>{' '}
                                    and we will find a time.
                                </p>
                            </div>
                        )}

                        {selectedDate && day && (
                            <>
                                <h3 className="mt-6 mb-2 text-xl">
                                    {day.label}
                                </h3>
                                <div className="flex flex-wrap gap-2">
                                    {slots.map((s) => (
                                        <button
                                            key={s.time}
                                            type="button"
                                            disabled={!s.available}
                                            onClick={() => set('time', s.time)}
                                            className={cn(
                                                choiceButton,
                                                data.time === s.time &&
                                                    choiceOn,
                                            )}
                                        >
                                            {s.time}
                                        </button>
                                    ))}
                                </div>
                            </>
                        )}

                        <InputError
                            className="mt-3"
                            message={errors.time ?? errors.date}
                        />

                        <div className="mt-6 flex gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setStep(1)}
                            >
                                Back
                            </Button>
                            <Button onClick={goDetails}>Continue</Button>
                        </div>
                    </div>
                )}

                {step === 3 && (
                    <div className="grid max-w-140 gap-4 rounded border bg-card p-5">
                        <h2 className="text-2xl">Your details</h2>

                        <div className="grid gap-2">
                            <Label htmlFor="mode">Meeting type</Label>
                            <NativeSelect
                                id="mode"
                                value={data.mode}
                                onChange={(e) => set('mode', e.target.value)}
                            >
                                {modes.map((m) => (
                                    <option key={m.value} value={m.value}>
                                        {m.label}
                                    </option>
                                ))}
                            </NativeSelect>
                            <p className="text-sm text-muted-foreground">
                                {data.mode === 'in_person'
                                    ? `Venue: ${venue}`
                                    : 'Call details will be sent by email.'}
                            </p>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Full name</Label>
                            <Input
                                id="name"
                                autoComplete="name"
                                value={data.name}
                                onChange={(e) => set('name', e.target.value)}
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">Email</Label>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="email"
                                value={data.email}
                                disabled={!!user}
                                onChange={(e) => set('email', e.target.value)}
                            />
                            <InputError message={errors.email} />
                            {!user && (
                                <p className="text-sm text-muted-foreground">
                                    We will create a free account with this
                                    email so you can manage your bookings. You
                                    will get a link to set your password.
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="phone">Phone</Label>
                            <Input
                                id="phone"
                                type="tel"
                                autoComplete="tel"
                                placeholder="+254 7…"
                                value={data.phone}
                                onChange={(e) => set('phone', e.target.value)}
                            />
                            <InputError message={errors.phone} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="notes">Notes</Label>
                            <Textarea
                                id="notes"
                                rows={3}
                                value={data.notes}
                                onChange={(e) => set('notes', e.target.value)}
                            />
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={data.wants_reminders}
                                onChange={(e) =>
                                    set('wants_reminders', e.target.checked)
                                }
                            />
                            Send me reminders 24 hours and 1 hour before
                        </label>

                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setStep(2)}
                            >
                                Back
                            </Button>
                            <Button onClick={goReview}>Review</Button>
                        </div>
                    </div>
                )}

                {step === 4 && (
                    <div>
                        <h2 className="mb-3 text-2xl">Review and confirm</h2>
                        <dl className="mb-4 max-w-130 divide-y divide-dashed rounded border border-t-[5px] border-t-brand bg-card p-5">
                            {[
                                [
                                    'Service',
                                    `${type?.label} (${type?.duration} min)`,
                                ],
                                ['When', `${day?.label}, ${data.time} EAT`],
                                ['Meeting', mode?.label],
                                ['Name', data.name],
                                ['Email', data.email],
                            ].map(([k, v]) => (
                                <div
                                    key={k}
                                    className="flex justify-between gap-3 py-2"
                                >
                                    <dt className="text-muted-foreground">
                                        {k}
                                    </dt>
                                    <dd className="text-right font-semibold">
                                        {v}
                                    </dd>
                                </div>
                            ))}
                        </dl>

                        <InputError className="mb-3" message={errors.time} />

                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setStep(3)}
                            >
                                Back
                            </Button>
                            <Button
                                variant="brand"
                                disabled={processing}
                                onClick={confirm}
                            >
                                {processing
                                    ? 'Booking…'
                                    : 'Confirm appointment'}
                            </Button>
                        </div>
                    </div>
                )}
            </Section>
        </>
    );
}
