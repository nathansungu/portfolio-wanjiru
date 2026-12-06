import { Head, Link, useForm } from '@inertiajs/react';
import { Smartphone, Wallet } from 'lucide-react';
import { ClientSearch } from '@/components/admin/client-search';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatKes, localPhone } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index, store } from '@/routes/admin/orders';
import type { BookOption, ClientOption, Option } from '@/types/shop';

type Payment = 'paid' | 'prompt';

export default function CreateOrder({
    books,
    clients,
    manualMethods,
    selectedClientId,
}: {
    books: BookOption[];
    clients: ClientOption[];
    selectedClientId: number | null;
    manualMethods: Option[];
}) {
    const form = useForm({
        user_id: selectedClientId ? String(selectedClientId) : '',
        phone: '',
        book_ids: [] as number[],
        payment: 'paid' as Payment,
        payment_method: manualMethods[0]?.value ?? '',
        reference: '',
        notes: '',
    });

    const errors = form.errors as Record<string, string>;
    const bookError =
        errors.book_ids ??
        Object.entries(errors).find(([k]) => k.startsWith('book_ids.'))?.[1];

    const total = books
        .filter((b) => form.data.book_ids.includes(b.id))
        .reduce((sum, b) => sum + b.priceKes, 0);

    const toggleBook = (id: number, checked: boolean) =>
        form.setData(
            'book_ids',
            checked
                ? [...form.data.book_ids, id]
                : form.data.book_ids.filter((b) => b !== id),
        );

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url);
    };

    return (
        <>
            <Head title="New order" />
            <p className="mb-3">
                <Link
                    href={index()}
                    className="text-brand-strong underline underline-offset-4"
                >
                    Back to orders
                </Link>
            </p>
            <h1 className="mb-1 text-3xl">New order</h1>
            <p className="mb-5 text-muted-foreground">
                Sell books to a client directly at catalogue price.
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

                <section className="grid gap-3 rounded border bg-card p-5">
                    <h2 className="text-lg">Books</h2>
                    {books.length === 0 ? (
                        <p className="text-muted-foreground">
                            There are no published books to sell.
                        </p>
                    ) : (
                        <ul className="grid gap-1">
                            {books.map((b) => {
                                const checked = form.data.book_ids.includes(
                                    b.id,
                                );

                                return (
                                    <li key={b.id}>
                                        <label
                                            className={cn(
                                                'flex cursor-pointer items-center gap-3 rounded-md border px-3 py-2.5 transition-colors',
                                                checked
                                                    ? 'border-brand bg-brand/5'
                                                    : 'border-transparent hover:bg-muted',
                                            )}
                                        >
                                            <Checkbox
                                                checked={checked}
                                                onCheckedChange={(v) =>
                                                    toggleBook(b.id, v === true)
                                                }
                                            />
                                            <span className="flex-1">
                                                {b.title}
                                            </span>
                                            <span className="text-muted-foreground tabular-nums">
                                                {formatKes(b.priceKes)}
                                            </span>
                                        </label>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                    <InputError message={bookError} />
                    <p className="flex justify-between border-t pt-3 text-lg">
                        <span>Total</span>
                        <b className="tabular-nums">{formatKes(total)}</b>
                    </p>
                </section>

                <section className="grid gap-4 rounded border bg-card p-5">
                    <h2 className="text-lg">Payment</h2>

                    <div
                        role="radiogroup"
                        aria-label="Payment"
                        className="grid gap-3 sm:grid-cols-2"
                    >
                        {(
                            [
                                {
                                    value: 'paid',
                                    icon: Wallet,
                                    title: 'Already received',
                                    hint: 'Record a cash, bank or M-Pesa payment. Books unlock now.',
                                },
                                {
                                    value: 'prompt',
                                    icon: Smartphone,
                                    title: 'Send M-Pesa prompt',
                                    hint: 'The client approves on their phone. Books unlock once they pay.',
                                },
                            ] as const
                        ).map((opt) => {
                            const active = form.data.payment === opt.value;

                            return (
                                <button
                                    key={opt.value}
                                    type="button"
                                    role="radio"
                                    aria-checked={active}
                                    onClick={() =>
                                        form.setData('payment', opt.value)
                                    }
                                    className={cn(
                                        'flex gap-3 rounded-md border p-3 text-left transition-colors',
                                        active
                                            ? 'border-brand bg-brand/5 ring-1 ring-brand'
                                            : 'hover:bg-muted',
                                    )}
                                >
                                    <opt.icon
                                        className={cn(
                                            'mt-0.5 size-5 shrink-0',
                                            active
                                                ? 'text-brand'
                                                : 'text-muted-foreground',
                                        )}
                                    />
                                    <span>
                                        <span className="block font-medium">
                                            {opt.title}
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            {opt.hint}
                                        </span>
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    {form.data.payment === 'paid' ? (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="payment_method">Paid by</Label>
                                <NativeSelect
                                    id="payment_method"
                                    value={form.data.payment_method}
                                    onChange={(e) =>
                                        form.setData(
                                            'payment_method',
                                            e.target.value,
                                        )
                                    }
                                >
                                    {manualMethods.map((m) => (
                                        <option key={m.value} value={m.value}>
                                            {m.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <InputError
                                    message={form.errors.payment_method}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="reference">
                                    Receipt / reference{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Input
                                    id="reference"
                                    placeholder="e.g. SLK4H7XYZ2"
                                    value={form.data.reference}
                                    onChange={(e) =>
                                        form.setData(
                                            'reference',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError message={form.errors.reference} />
                            </div>
                        </div>
                    ) : (
                        <div className="grid gap-2 sm:max-w-1/2">
                            <Label htmlFor="phone">M-Pesa phone number</Label>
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
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="notes">
                            Notes{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional, only you see these)
                            </span>
                        </Label>
                        <Textarea
                            id="notes"
                            rows={2}
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                        <InputError message={form.errors.notes} />
                    </div>
                </section>

                <div className="flex gap-3">
                    <Button
                        type="submit"
                        variant="brand"
                        disabled={
                            form.processing ||
                            form.data.book_ids.length === 0 ||
                            form.data.user_id === ''
                        }
                    >
                        {form.processing && <Spinner />}
                        {form.data.payment === 'paid'
                            ? `Record paid order · ${formatKes(total)}`
                            : `Send M-Pesa prompt · ${formatKes(total)}`}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={index()}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
