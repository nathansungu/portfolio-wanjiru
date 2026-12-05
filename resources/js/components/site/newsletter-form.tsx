import { Form, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { subscribe } from '@/routes/newsletter';

export function NewsletterForm() {
    const leadMagnet = usePage().props.leadMagnet as string | null;

    return (
        <Form
            {...subscribe.form()}
            resetOnSuccess
            options={{ preserveScroll: true }}
            className="grid gap-2"
        >
            {({ processing, errors }) => (
                <>
                    <label htmlFor="newsletter-email" className="text-white/80">
                        {leadMagnet
                            ? `Get tax deadlines and tips by email, plus a free ${leadMagnet}.`
                            : 'Get tax deadlines and tips by email.'}
                    </label>
                    <div className="flex gap-2">
                        <input
                            id="newsletter-email"
                            name="email"
                            type="email"
                            required
                            autoComplete="email"
                            placeholder="you@example.com"
                            className="min-w-0 flex-1 rounded-md border border-white/20 bg-white/10 px-3 py-2 text-white placeholder:text-white/50"
                        />
                        <Button
                            type="submit"
                            variant="brand"
                            disabled={processing}
                        >
                            Subscribe
                        </Button>
                    </div>
                    <InputError
                        message={errors.email}
                        className="text-red-300"
                    />
                </>
            )}
        </Form>
    );
}
