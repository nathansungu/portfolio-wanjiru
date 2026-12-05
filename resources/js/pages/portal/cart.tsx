import { EmptyState } from '@/components/empty-state';
import { ShoppingCart } from 'lucide-react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { BookCover } from '@/components/site/book-cover';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatKes } from '@/lib/format';
import { checkout } from '@/routes/portal';
import { remove } from '@/routes/portal/cart';
import { index } from '@/routes/shop';
import type { Book } from '@/types/shop';

export default function Cart({
    books,
    totalKes,
}: {
    books: Book[];
    totalKes: number;
}) {
    const { auth } = usePage().props;
    const form = useForm({
        payment_method: 'mpesa' as const,
        // Prefilled from Settings -> Profile; stored as 2547XXXXXXXX.
        phone: auth.user.phone ? `0${auth.user.phone.slice(3)}` : '',
    });
    const errors = form.errors as Record<string, string>;

    return (
        <>
            <Head title="Cart" />
            <div>
                <h1 className="mb-6 text-3xl">Your cart</h1>

                {books.length === 0 ? (
                    <EmptyState
                        icon={ShoppingCart}
                        title="Your cart is empty"
                        text="Toolkits and guides you add will wait here until you pay with M-Pesa."
                        action={{ label: 'Browse the shop', href: index() }}
                    />
                ) : (
                    <div className="grid gap-8 md:grid-cols-[1fr_340px]">
                        <ul className="grid gap-3">
                            {books.map((b) => (
                                <li
                                    key={b.id}
                                    className="flex items-center gap-4 rounded-lg border bg-card p-3"
                                >
                                    <BookCover
                                        book={b}
                                        variant="thumb"
                                        className="w-10 shrink-0"
                                    />
                                    <div className="mr-auto">
                                        <b>{b.title}</b>
                                        <div className="text-muted-foreground">
                                            {formatKes(b.priceKes)}
                                        </div>
                                    </div>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.delete(remove(b.slug).url, {
                                                preserveScroll: true,
                                            })
                                        }
                                    >
                                        Remove
                                    </Button>
                                </li>
                            ))}
                        </ul>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(checkout().url);
                            }}
                            className="grid content-start gap-4 rounded-lg border bg-card p-5"
                        >
                            <p className="flex justify-between text-lg">
                                <span>Total</span>
                                <b>{formatKes(totalKes)}</b>
                            </p>
                            {
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">
                                        M-Pesa phone number
                                    </Label>
                                    <Input
                                        id="phone"
                                        inputMode="tel"
                                        placeholder="0712 345 678"
                                        value={form.data.phone}
                                        onChange={(e) =>
                                            form.setData(
                                                'phone',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError message={form.errors.phone} />
                                </div>
                            }
                            <InputError message={errors.cart} />
                            <p className="text-sm text-muted-foreground">
                                You will get an M-Pesa prompt on this number.
                                Enter your PIN to approve the payment.
                            </p>
                            <Button
                                type="submit"
                                variant="brand"
                                disabled={form.processing}
                            >
                                Pay {formatKes(totalKes)} with M-Pesa
                            </Button>
                        </form>
                    </div>
                )}
            </div>
        </>
    );
}
