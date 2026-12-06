import { useForm } from '@inertiajs/react';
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
import { store } from '@/routes/admin/users';

/**
 * "Add new user": creates a client account (CreateClient), which emails them
 * an invite to set their password. Used on the Clients page and above the client
 * search on the order / request / appointment forms; `onCreated` gets the new
 * email so the form can select the client once the page props refresh.
 */
export function AddClientDialog({
    open,
    onOpenChange,
    onCreated,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onCreated?: (email: string) => void;
}) {
    const form = useForm({ name: '', email: '', phone: '' });

    const close = (next: boolean) => {
        if (!next) {
            form.reset();
            form.clearErrors();
        }

        onOpenChange(next);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        // The dialog is portalled but React still bubbles submit to a parent form.
        e.stopPropagation();
        const email = form.data.email.trim().toLowerCase();

        form.post(store().url, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                close(false);
                onCreated?.(email);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={close}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Add new user</DialogTitle>
                        <DialogDescription>
                            Creates a client account and emails them a link to
                            set their password.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="new_client_name">Name</Label>
                        <Input
                            id="new_client_name"
                            name="name"
                            autoFocus
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="new_client_email">Email</Label>
                        <Input
                            id="new_client_email"
                            name="email"
                            type="email"
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                        <InputError message={form.errors.email} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="new_client_phone">
                            Phone{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional, prefills M-Pesa prompts)
                            </span>
                        </Label>
                        <Input
                            id="new_client_phone"
                            name="phone"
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

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => close(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            variant="brand"
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            Add and send invite
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
