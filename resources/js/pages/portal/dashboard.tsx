import { Head, usePage } from '@inertiajs/react';

export default function PortalDashboard() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="My account" />
            <section className="mx-auto w-full max-w-270 px-5 py-12">
                <h1 className="text-3xl">Hello, {auth.user.name}</h1>
                <p className="mt-3 text-muted-foreground">
                    Your requests, appointments and library will appear here.
                </p>
            </section>
        </>
    );
}
