import { Head } from '@inertiajs/react';

export default function AdminDashboard() {
    return (
        <>
            <Head title="Owner dashboard" />
            <h1 className="text-3xl">Owner dashboard</h1>
            <p className="mt-3 text-muted-foreground">
                Requests, appointments, services and more will be managed here.
            </p>
        </>
    );
}
