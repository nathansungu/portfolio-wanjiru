import { Head } from '@inertiajs/react';
import { site } from '@/lib/site';

export default function Home() {
    return (
        <>
            <Head title={site.tagline} />
            <section className="mx-auto w-full max-w-270 px-5 py-16">
                <h1 className="text-4xl">Clear numbers. Calm decisions.</h1>
                <p className="mt-4 max-w-prose text-muted-foreground">
                    Home page content is built in the next step.
                </p>
            </section>
        </>
    );
}
