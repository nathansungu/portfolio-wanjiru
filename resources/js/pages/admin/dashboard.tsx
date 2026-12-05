import { Head } from '@inertiajs/react';

export default function AdminDashboard({
    stats,
}: {
    stats: { label: string; value: number | string }[];
}) {
    return (
        <>
            <Head title="Dashboard" />
            <h1 className="mb-4 text-3xl">Dashboard</h1>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {stats.map((s) => (
                    <div
                        key={s.label}
                        className="rounded-lg border bg-card px-4 py-3.5"
                    >
                        <b className="block font-serif text-2xl text-primary">
                            {s.value}
                        </b>
                        <span className="text-sm text-muted-foreground">
                            {s.label}
                        </span>
                    </div>
                ))}
            </div>
        </>
    );
}
