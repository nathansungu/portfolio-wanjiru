import { Form, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { MailCheck } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { resend, verify } from '@/routes/two-factor/email';

const CODE_LENGTH = 6;

export default function EmailTwoFactor({ email }: { email: string }) {
    const [code, setCode] = useState('');
    const [resending, setResending] = useState(false);
    const inputRef = useRef<HTMLInputElement>(null);

    setLayoutProps({
        title: 'Check your email',
        description: 'Enter the 6-digit code we sent to sign you in.',
    });

    const resendCode = () => {
        router.post(
            resend().url,
            {},
            {
                preserveScroll: true,
                onStart: () => setResending(true),
                onFinish: () => {
                    setResending(false);
                    setCode('');
                    inputRef.current?.focus();
                },
            },
        );
    };

    return (
        <>
            <Head title="Verify your login" />

            <div className="mb-6 flex items-center gap-3 rounded-lg border bg-card p-3 text-sm">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand/10 text-brand">
                    <MailCheck className="size-4" />
                </span>
                <div className="min-w-0">
                    <p className="text-muted-foreground">Code sent to</p>
                    <p className="truncate font-medium">{email}</p>
                </div>
            </div>

            <Form
                {...verify.form()}
                className="space-y-5"
                resetOnError
                onError={() => {
                    setCode('');
                    inputRef.current?.focus();
                }}
                onSuccess={() => setCode('')}
            >
                {({ errors, processing }) => (
                    <>
                        <div className="flex flex-col items-center gap-3 text-center">
                            <InputOTP
                                ref={inputRef}
                                name="code"
                                maxLength={CODE_LENGTH}
                                value={code}
                                onChange={setCode}
                                onComplete={() =>
                                    inputRef.current?.form?.requestSubmit()
                                }
                                disabled={processing}
                                pattern={REGEXP_ONLY_DIGITS}
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                aria-label="6-digit login code"
                                autoFocus
                            >
                                <InputOTPGroup>
                                    {Array.from(
                                        { length: CODE_LENGTH },
                                        (_, i) => (
                                            <InputOTPSlot key={i} index={i} />
                                        ),
                                    )}
                                </InputOTPGroup>
                            </InputOTP>

                            <InputError message={errors.code} />

                            <p className="text-xs text-muted-foreground">
                                You can paste the code straight from the email.
                                It expires in 10 minutes.
                            </p>
                        </div>

                        <Button
                            type="submit"
                            variant="brand"
                            className="w-full"
                            disabled={processing || code.length < CODE_LENGTH}
                        >
                            {processing && <Spinner />}
                            Verify and continue
                        </Button>
                    </>
                )}
            </Form>

            <div className="mt-6 flex items-center justify-between border-t pt-4 text-sm text-muted-foreground">
                <span>
                    Didn&apos;t get it?{' '}
                    <button
                        type="button"
                        className="font-medium text-foreground underline underline-offset-4 disabled:opacity-50"
                        onClick={resendCode}
                        disabled={resending}
                    >
                        {resending ? 'Sending…' : 'Send a new code'}
                    </button>
                </span>
                <Link
                    href={logout()}
                    method="post"
                    as="button"
                    className="underline underline-offset-4 hover:text-foreground"
                >
                    Log out
                </Link>
            </div>
        </>
    );
}
