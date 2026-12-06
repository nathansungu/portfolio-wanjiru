import { UserPlus, X } from 'lucide-react';
import { useEffect, useId, useMemo, useState } from 'react';
import { AddClientDialog } from '@/components/admin/add-client-dialog';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { ClientOption } from '@/types/shop';

const MAX_RESULTS = 8;

/** "0712 345" also matches the stored 254712345... form. */
function matches(c: ClientOption, term: string): boolean {
    const q = term.trim().toLowerCase();

    if (q === '') {
        return true;
    }

    const digits = q.replace(/\D+/g, '');
    const phone = digits.startsWith('0') ? `254${digits.slice(1)}` : digits;

    return (
        c.name.toLowerCase().includes(q) ||
        c.email.toLowerCase().includes(q) ||
        (phone.length >= 3 && (c.phone ?? '').includes(phone))
    );
}

/**
 * "Who is this for?" on the owner's order / request / appointment forms.
 * Search existing clients by name, email or phone; someone new is added first
 * with "Add new user" (which emails them an invite) and then selected here.
 * Records are only ever created for existing clients.
 */
export function ClientSearch({
    clients,
    value,
    onChange,
    error,
}: {
    clients: ClientOption[];
    /** The selected client's id, or '' for none. */
    value: string;
    onChange: (id: string, client: ClientOption | null) => void;
    error?: string;
}) {
    const listId = useId();
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(0);
    const [adding, setAdding] = useState(false);
    const [pendingEmail, setPendingEmail] = useState<string | null>(null);

    const selected = clients.find((c) => String(c.id) === value) ?? null;
    const results = useMemo(
        () => clients.filter((c) => matches(c, query)).slice(0, MAX_RESULTS),
        [clients, query],
    );

    // After "Add new user" the page props refresh; select the new client then.
    useEffect(() => {
        if (!pendingEmail) {
            return;
        }

        const created = clients.find(
            (c) => c.email.toLowerCase() === pendingEmail,
        );

        if (created) {
            onChange(String(created.id), created);
            setPendingEmail(null);
        }
    }, [clients, pendingEmail, onChange]);

    const pick = (c: ClientOption) => {
        onChange(String(c.id), c);
        setQuery('');
        setOpen(false);
    };

    const onKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setOpen(true);
            setActive((i) => Math.min(i + 1, results.length - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive((i) => Math.max(i - 1, 0));
        } else if (e.key === 'Enter') {
            // Never submit the surrounding form from the search box.
            e.preventDefault();

            if (open && results[active]) {
                pick(results[active]);
            }
        } else if (e.key === 'Escape') {
            setOpen(false);
        }
    };

    return (
        <section className="grid gap-3 rounded border bg-card p-5">
            <div className="flex items-center justify-between gap-3">
                <h2 id={`${listId}-label`} className="text-lg">
                    Client
                </h2>
                <Button
                    type="button"
                    variant="link"
                    size="sm"
                    className="h-auto px-0 text-brand-strong"
                    onClick={() => setAdding(true)}
                >
                    <UserPlus />
                    Add new user
                </Button>
            </div>

            {selected ? (
                <div className="flex items-start justify-between gap-3 rounded-md border border-brand bg-brand/5 px-3 py-2.5">
                    <div className="min-w-0">
                        <p className="truncate font-medium">{selected.name}</p>
                        <p className="truncate text-sm text-muted-foreground">
                            {selected.email}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => onChange('', null)}
                        aria-label={`Change client (currently ${selected.name})`}
                    >
                        <X />
                        Change
                    </Button>
                </div>
            ) : (
                <div className="relative">
                    <Input
                        id={`${listId}-input`}
                        name="user_id"
                        role="combobox"
                        aria-labelledby={`${listId}-label`}
                        autoComplete="off"
                        placeholder={
                            clients.length > 0
                                ? 'Search by name, email or phone'
                                : 'No clients yet. Add one first.'
                        }
                        disabled={clients.length === 0}
                        aria-expanded={open}
                        aria-controls={`${listId}-list`}
                        aria-autocomplete="list"
                        aria-activedescendant={
                            open && results[active]
                                ? `${listId}-opt-${results[active].id}`
                                : undefined
                        }
                        value={query}
                        onChange={(e) => {
                            setQuery(e.target.value);
                            setActive(0);
                            setOpen(true);
                        }}
                        onFocus={() => setOpen(true)}
                        // Delay so a click on an option lands before the list closes.
                        onBlur={() => setTimeout(() => setOpen(false), 120)}
                        onKeyDown={onKeyDown}
                    />
                    {open && clients.length > 0 && (
                        <ul
                            id={`${listId}-list`}
                            role="listbox"
                            className="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-md border bg-popover p-1 shadow-md"
                        >
                            {results.map((c, i) => (
                                <li
                                    key={c.id}
                                    id={`${listId}-opt-${c.id}`}
                                    role="option"
                                    aria-selected={i === active}
                                    onMouseDown={(e) => e.preventDefault()}
                                    onClick={() => pick(c)}
                                    onMouseEnter={() => setActive(i)}
                                    className={cn(
                                        'cursor-pointer rounded px-3 py-2 text-sm',
                                        i === active && 'bg-muted',
                                    )}
                                >
                                    <span className="font-medium">
                                        {c.name}
                                    </span>
                                    <span className="block truncate text-muted-foreground">
                                        {c.email}
                                    </span>
                                </li>
                            ))}
                            {results.length === 0 && (
                                <li className="px-3 py-2 text-sm text-muted-foreground">
                                    No client matches “{query}”. Use “Add new
                                    user” above.
                                </li>
                            )}
                        </ul>
                    )}
                </div>
            )}
            <InputError message={error} />

            <AddClientDialog
                open={adding}
                onOpenChange={setAdding}
                onCreated={setPendingEmail}
            />
        </section>
    );
}
