import { Form, Head, router, setLayoutProps } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { ChevronDown, KeyRound, Mail, Smartphone } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import {
    send as sendEmailCode,
    verify as verifyEmailCode,
} from '@/routes/two-factor/challenge-email';
import { store } from '@/routes/two-factor/login';

/** How the user is proving it's them: the authenticator app (default), an emailed code, or a recovery code. */
type Mode = 'app' | 'email' | 'recovery';

/** Seconds before "Resend code" can be used again (the server allows 3 per minute). */
const RESEND_SECONDS = 60;

const linkClass =
    'cursor-pointer text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! disabled:cursor-not-allowed disabled:opacity-50 dark:decoration-neutral-500';

/**
 * Fortify's challenge for users with an authenticator app. The app code is
 * the default; "Other options" offers an emailed code (any user) or a
 * recovery code. The email option sends the code first, then the same boxes
 * take the emailed code and post it to our own route.
 */
export default function TwoFactorChallenge({
    email,
}: {
    email: string | null;
}) {
    const [mode, setMode] = useState<Mode>('app');
    const [code, setCode] = useState('');
    const [sending, setSending] = useState(false);
    const [cooldown, setCooldown] = useState(0);

    useEffect(() => {
        if (cooldown <= 0) {
            return;
        }

        const timer = window.setTimeout(() => setCooldown((s) => s - 1), 1000);

        return () => window.clearTimeout(timer);
    }, [cooldown]);

    const copy: Record<Mode, { title: string; description: string }> = {
        app: {
            title: 'Authentication code',
            description:
                'Enter the authentication code provided by your authenticator application.',
        },
        email: {
            title: 'Email code',
            description: `Enter the 6-digit code we emailed to ${email ?? 'your email address'}. It expires in 10 minutes.`,
        },
        recovery: {
            title: 'Recovery code',
            description:
                'Please confirm access to your account by entering one of your emergency recovery codes.',
        },
    };

    setLayoutProps(copy[mode]);

    const switchTo = (next: Mode) => {
        setCode('');
        setMode(next);
    };

    const sendCode = () =>
        router.post(
            sendEmailCode().url,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setSending(true),
                onFinish: () => setSending(false),
                onSuccess: () => {
                    switchTo('email');
                    setCooldown(RESEND_SECONDS);
                },
            },
        );

    const options: { mode: Mode; label: string; icon: typeof Mail }[] = [
        { mode: 'app', label: 'Use my authenticator app', icon: Smartphone },
        { mode: 'email', label: 'Email me a code', icon: Mail },
        { mode: 'recovery', label: 'Use a recovery code', icon: KeyRound },
    ];

    return (
        <>
            <Head title="Two-factor authentication" />

            <div className="space-y-6">
                <Form
                    // A fresh form per mode: the email code goes to our route, the others to Fortify.
                    key={mode}
                    {...(mode === 'email'
                        ? verifyEmailCode.form()
                        : store.form())}
                    className="space-y-4"
                    resetOnError
                    resetOnSuccess={mode !== 'recovery'}
                >
                    {({ errors, processing }) => (
                        <>
                            {mode === 'recovery' ? (
                                <>
                                    <Input
                                        name="recovery_code"
                                        type="text"
                                        placeholder="Enter recovery code"
                                        aria-label="Recovery code"
                                        autoFocus
                                        required
                                    />
                                    <InputError
                                        message={errors.recovery_code}
                                    />
                                </>
                            ) : (
                                <div className="flex flex-col items-center justify-center space-y-3 text-center">
                                    <div className="flex w-full items-center justify-center">
                                        <InputOTP
                                            name="code"
                                            maxLength={OTP_MAX_LENGTH}
                                            value={code}
                                            onChange={(value) => setCode(value)}
                                            disabled={processing}
                                            pattern={REGEXP_ONLY_DIGITS}
                                            aria-label={
                                                mode === 'email'
                                                    ? 'Code from your email'
                                                    : 'Code from your authenticator app'
                                            }
                                            autoFocus
                                        >
                                            <InputOTPGroup>
                                                {Array.from(
                                                    { length: OTP_MAX_LENGTH },
                                                    (_, index) => (
                                                        <InputOTPSlot
                                                            key={index}
                                                            index={index}
                                                        />
                                                    ),
                                                )}
                                            </InputOTPGroup>
                                        </InputOTP>
                                    </div>
                                    <InputError message={errors.code} />
                                    {mode === 'email' && (
                                        <p className="text-sm text-muted-foreground">
                                            Didn&apos;t get it?{' '}
                                            <button
                                                type="button"
                                                className={linkClass}
                                                disabled={
                                                    sending || cooldown > 0
                                                }
                                                onClick={sendCode}
                                            >
                                                {cooldown > 0
                                                    ? `Resend code in ${cooldown}s`
                                                    : 'Resend code'}
                                            </button>
                                        </p>
                                    )}
                                </div>
                            )}

                            <Button
                                type="submit"
                                className="w-full"
                                disabled={processing}
                            >
                                Continue
                            </Button>

                            <div className="text-center text-sm text-muted-foreground">
                                <span>or you can </span>
                                <DropdownMenu>
                                    <DropdownMenuTrigger
                                        className={`${linkClass} inline-flex items-center gap-1`}
                                        disabled={sending}
                                    >
                                        {sending
                                            ? 'Sending code…'
                                            : 'Other options'}
                                        <ChevronDown className="size-3.5" />
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        align="center"
                                        className="w-60"
                                    >
                                        {options
                                            .filter((o) => o.mode !== mode)
                                            .map((o) => (
                                                <DropdownMenuItem
                                                    key={o.mode}
                                                    onSelect={() =>
                                                        o.mode === 'email'
                                                            ? sendCode()
                                                            : switchTo(o.mode)
                                                    }
                                                >
                                                    <o.icon className="size-4" />
                                                    {o.label}
                                                </DropdownMenuItem>
                                            ))}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
