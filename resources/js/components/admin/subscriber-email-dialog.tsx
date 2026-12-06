import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { email as fixEmail, store } from '@/routes/admin/subscribers';
import type { Subscriber } from '@/types/newsletter';

/**
 * "Invite subscriber" (no `subscriber`) or "Fix email" (with one). Either way
 * the address gets the confirmation email and only joins once they click it.
 */
export function SubscriberEmailDialog({
    open,
    onOpenChange,
    subscriber = null,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    subscriber?: Subscriber | null;
}) {
    const form = useForm({ email: '' });
    const fixing = subscriber !== null;

    // Start from the current address when fixing (the typo is usually small).
    useEffect(() => {
        if (open) {
            form.setData('email', subscriber?.email ?? '');
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, subscriber?.id]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const options = {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onOpenChange(false),
        };

        if (subscriber) {
            form.put(fixEmail(subscriber.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {fixing ? 'Fix email address' : 'Invite subscriber'}
                        </DialogTitle>
                        <DialogDescription>
                            {fixing
                                ? 'The corrected address gets a confirmation email and joins once they click it. The old address is removed.'
                                : 'For someone who asked to join. They get a confirmation email and are only subscribed once they click it.'}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="subscriber_email">Email address</Label>
                        <Input
                            id="subscriber_email"
                            name="email"
                            type="email"
                            autoComplete="off"
                            autoFocus
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                        <InputError message={form.errors.email} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            variant="brand"
                            disabled={
                                form.processing ||
                                form.data.email.trim() === '' ||
                                form.data.email.trim().toLowerCase() ===
                                    subscriber?.email
                            }
                        >
                            {form.processing && <Spinner />}
                            Send confirmation email
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
