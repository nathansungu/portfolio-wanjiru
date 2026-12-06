import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, Home, LayoutDashboard, RotateCw } from 'lucide-react';
import { Container } from '@/components/site/container';
import { Backdrop, riseOrder } from '@/components/site/page-header';
import { Seo } from '@/components/site/seo';
import { Button } from '@/components/ui/button';
import { contact, dashboard, home } from '@/routes';
import { index as blogIndex } from '@/routes/blog';
import { index as expertiseIndex } from '@/routes/expertise';
import { index as servicesIndex } from '@/routes/services';

type Status = 403 | 404 | 500 | 503;

const COPY: Record<Status, { title: string; text: string }> = {
    404: {
        title: 'This page could not be found',
        text: 'The link may be old or mistyped, or the page has moved. These might help instead:',
    },
    403: {
        title: 'You do not have access to this page',
        text: 'If you think you should, sign in with the right account or get in touch.',
    },
    500: {
        title: 'Something went wrong on our side',
        text: 'It is not you. The problem has been logged. Please try again in a moment.',
    },
    503: {
        title: 'Back in a few minutes',
        text: 'The site is having a short maintenance break. Please check back shortly.',
    },
};

/**
 * Themed page for 404 / 403 / 500 / 503, rendered by App\Support\ErrorPage.
 * Lives under public/ so it gets the visitor or signed-in layout like other public pages.
 */
export default function ErrorPage({ status }: { status: Status }) {
    // `auth.user` is null for guests at runtime, even though the shared type says otherwise.
    const user = (usePage().props.auth as { user: unknown } | undefined)?.user;
    const copy = COPY[status] ?? COPY[500];
    const serverError = status >= 500;

    return (
        <>
            <Seo />
            <section className="relative isolate flex min-h-[70svh] items-center overflow-x-clip py-16">
                <Backdrop compact />
                <Container>
                    <div className="mx-auto max-w-2xl text-center">
                        <p
                            className="hero-rise bg-linear-to-br from-brand-strong to-cta bg-clip-text font-serif text-8xl leading-none font-semibold text-transparent md:text-9xl"
                            style={riseOrder(0)}
                            aria-hidden
                        >
                            {status}
                        </p>
                        <h1
                            className="hero-rise mt-4 mb-3 text-3xl md:text-4xl"
                            style={riseOrder(1)}
                        >
                            <span className="sr-only">Error {status}: </span>
                            {copy.title}
                        </h1>
                        <p
                            className="hero-rise mx-auto mb-7 max-w-prose text-muted-foreground md:text-lg"
                            style={riseOrder(2)}
                        >
                            {copy.text}
                        </p>

                        <div
                            className="hero-rise flex flex-col justify-center gap-3 sm:flex-row"
                            style={riseOrder(3)}
                        >
                            {serverError && (
                                <Button
                                    variant="brand"
                                    size="lg"
                                    onClick={() => window.location.reload()}
                                >
                                    <RotateCw />
                                    Try again
                                </Button>
                            )}
                            {user ? (
                                <Button
                                    asChild
                                    variant={serverError ? 'outline' : 'brand'}
                                    size="lg"
                                >
                                    <Link href={dashboard()}>
                                        <LayoutDashboard />
                                        Back to my dashboard
                                    </Link>
                                </Button>
                            ) : (
                                <Button
                                    asChild
                                    variant={serverError ? 'outline' : 'brand'}
                                    size="lg"
                                >
                                    <Link href={home()}>
                                        <Home />
                                        Go to the home page
                                    </Link>
                                </Button>
                            )}
                            {!serverError && (
                                <Button asChild variant="outline" size="lg">
                                    <Link href={contact()}>Contact me</Link>
                                </Button>
                            )}
                        </div>

                        {status === 404 && (
                            <ul
                                className="hero-rise mt-10 grid gap-3 text-left sm:grid-cols-3"
                                style={riseOrder(4)}
                            >
                                {[
                                    {
                                        label: 'Services',
                                        href: servicesIndex(),
                                    },
                                    {
                                        label: 'Expertise',
                                        href: expertiseIndex(),
                                    },
                                    { label: 'Blogs', href: blogIndex() },
                                ].map((l) => (
                                    <li key={l.label}>
                                        <Link
                                            href={l.href}
                                            className="group card-interactive flex items-center justify-between rounded-xl border bg-card px-4 py-3 font-medium hover:border-brand"
                                        >
                                            {l.label}
                                            <ArrowRight className="size-4 text-brand-strong transition-transform group-hover:translate-x-1" />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </Container>
            </section>
        </>
    );
}
