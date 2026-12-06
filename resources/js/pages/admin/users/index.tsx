import { Head, router } from '@inertiajs/react';
import {
    CalendarPlus,
    ClipboardPlus,
    Mail,
    Phone,
    ReceiptText,
    Search,
    UserPlus,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { AddClientDialog } from '@/components/admin/add-client-dialog';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
    StatusBadge,
} from '@/components/admin/data-table';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create as newAppointment } from '@/routes/admin/appointments';
import { create as newOrder } from '@/routes/admin/orders';
import { create as newRequest } from '@/routes/admin/requests';
import { index } from '@/routes/admin/users';
import type { Client } from '@/types/clients';
import type { PageMeta } from '@/types/pagination';

const COLUMNS = 5;

export default function Users({
    users,
    page,
    search,
}: {
    users: Client[];
    page: PageMeta;
    search: string;
}) {
    const [adding, setAdding] = useState(false);
    const [query, setQuery] = useState(search);
    const first = useRef(true);

    // Search as you type (debounced); the URL keeps ?q= so results can be shared or reloaded.
    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const t = setTimeout(() => {
            router.get(
                index({ query: query.trim() ? { q: query.trim() } : {} }).url,
                {},
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(t);
    }, [query]);

    return (
        <>
            <Head title="Clients" />
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Clients</h1>
                <Button variant="brand" onClick={() => setAdding(true)}>
                    <UserPlus />
                    Add client
                </Button>
            </div>

            <div className="relative mb-4 max-w-md">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    type="search"
                    aria-label="Search clients"
                    placeholder="Search by name, email or phone"
                    className="pl-9"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                />
            </div>

            <DataTable>
                <DataTableHead>
                    <th>Client</th>
                    <th className="hidden w-40 md:table-cell">Phone</th>
                    <th className="hidden lg:table-cell">Activity</th>
                    <th className="w-28">Account</th>
                </DataTableHead>
                <tbody>
                    {users.map((u) => (
                        <UserRow key={u.id} user={u} />
                    ))}
                    {users.length === 0 && (
                        <DataTableEmpty colSpan={COLUMNS}>
                            {search
                                ? `No client matches “${search}”.`
                                : 'No clients yet. Clients appear here when they sign up, book, or when you add them.'}
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
            <Pagination page={page} />

            <AddClientDialog open={adding} onOpenChange={setAdding} />
        </>
    );
}

function activity(u: Client): string {
    const parts = [
        [u.appointmentsCount, 'appointment'],
        [u.requestsCount, 'request'],
        [u.ordersCount, 'order'],
    ] as const;

    const text = parts
        .filter(([n]) => n > 0)
        .map(([n, word]) => `${n} ${word}${n === 1 ? '' : 's'}`)
        .join(' · ');

    return text || 'Nothing yet';
}

function UserRow({ user: u }: { user: Client }) {
    const forClient = { query: { client: u.id } };

    return (
        <DataTableRow>
            <td>
                <RowActions
                    label={u.name}
                    actions={[
                        {
                            label: 'New appointment',
                            icon: CalendarPlus,
                            href: newAppointment(forClient).url,
                        },
                        {
                            label: 'New request',
                            icon: ClipboardPlus,
                            href: newRequest(forClient).url,
                        },
                        {
                            label: 'New order',
                            icon: ReceiptText,
                            href: newOrder(forClient).url,
                        },
                        {
                            label: 'Email',
                            icon: Mail,
                            external: `mailto:${u.email}`,
                            separated: true,
                        },
                        ...(u.phone
                            ? [
                                  {
                                      label: 'Call',
                                      icon: Phone,
                                      external: `tel:${u.phone.replace(/\s+/g, '')}`,
                                  },
                              ]
                            : []),
                    ]}
                />
            </td>
            <td>
                <span className="font-medium text-foreground">{u.name}</span>
                <div className="break-all text-muted-foreground">{u.email}</div>
                {/* Phone and activity columns are hidden on small screens. */}
                {u.phone && (
                    <div className="text-muted-foreground md:hidden">
                        {u.phone}
                    </div>
                )}
                <div className="text-xs text-muted-foreground lg:hidden">
                    {activity(u)} · joined {u.joined}
                </div>
            </td>
            <td className="hidden whitespace-nowrap md:table-cell">
                {u.phone ?? <span className="text-muted-foreground">-</span>}
            </td>
            <td className="hidden lg:table-cell">
                {activity(u)}
                <div className="text-xs text-muted-foreground">
                    Joined {u.joined}
                </div>
            </td>
            <td>
                <StatusBadge
                    on={u.active}
                    onLabel="Active"
                    offLabel="Invited"
                />
            </td>
        </DataTableRow>
    );
}
