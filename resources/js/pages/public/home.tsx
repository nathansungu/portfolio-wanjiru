import { Seo } from '@/components/site/seo';
import { Link } from '@inertiajs/react';
import { Container, Eyebrow, Section } from '@/components/site/container';
import { CtaBand } from '@/components/site/cta-band';
import { ExpertiseArt } from '@/components/site/expertise-art';
import { Portrait } from '@/components/site/portrait';
import { InsightsCarousel } from '@/components/site/insights-carousel';
import { ServiceCard } from '@/components/site/service-card';
import { Button } from '@/components/ui/button';
import { about, book } from '@/routes';
import {
    index as expertiseIndex,
    show as expertiseShow,
} from '@/routes/expertise';
import { index as servicesIndex } from '@/routes/services';
import type { Expertise, Stat, Testimonial } from '@/types/site';
import type { Post } from '@/types/blog';
import type { Service } from '@/types/services';
import type { Book as BookType } from '@/types/shop';
import { BookCard } from '@/components/site/book-card';
import { index as shopIndex } from '@/routes/shop';

export default function Home({
    expertise,
    about: aboutText,
    testimonials,
    nextSlot,
    services,
    posts,
    books,
}: {
    expertise: Expertise[];
    about: {
        lead: string;
        photoUrl: string | null;
        photoSrcSet: string | null;
        stats: Stat[];
        credentials: string[];
    };
    testimonials: Testimonial[];
    nextSlot: string | null;
    services: Service[];
    posts: Post[];
    books: BookType[];
}) {
    return (
        <>
            <Seo />

            <section className="relative isolate flex min-h-[calc(100svh-4.5rem)] items-center overflow-x-clip py-12 md:py-16">
                {/* Soft brand glow so a text-only hero does not feel empty. */}
                <div
                    aria-hidden
                    className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60%_55%_at_85%_20%,color-mix(in_oklab,var(--brand)_22%,transparent),transparent_70%),radial-gradient(45%_45%_at_10%_90%,color-mix(in_oklab,var(--cta)_20%,transparent),transparent_70%)]"
                />
                <Container>
                    <div className="max-w-3xl animate-in text-left duration-700 fade-in slide-in-from-bottom-4">
                        <Eyebrow>CPA(K) · Auditor · Financial advisor</Eyebrow>
                        <h1 className="mb-4 text-4xl text-balance md:text-6xl">
                            Clear numbers. Calm decisions.
                        </h1>
                        <p className="mb-6 max-w-prose text-base text-pretty text-muted-foreground md:text-lg">
                            Audit, tax and financial advisory for SMEs, SACCOs
                            and NGOs in Kenya. I help you stay compliant, keep
                            clean books and plan with confidence.
                        </p>
                        <div className="mb-8 flex flex-col gap-3 sm:flex-row">
                            <Button asChild variant="brand" size="lg">
                                <Link href={book()}>Book a consultation</Link>
                            </Button>
                            <Button asChild variant="outline" size="lg">
                                <Link href={expertiseIndex()}>
                                    Explore expertise
                                </Link>
                            </Button>
                        </div>
                        <ul className="flex flex-wrap gap-x-8 gap-y-4 border-t pt-5 md:gap-10">
                            {aboutText.stats.map(({ value, label }) => (
                                <li key={label}>
                                    <b className="block font-serif text-2xl font-semibold text-primary md:text-3xl">
                                        {value}
                                    </b>
                                    <span className="text-xs text-muted-foreground sm:text-sm">
                                        {label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        {aboutText.credentials.length > 0 && (
                            <ul
                                aria-label="Credentials"
                                className="mt-5 flex flex-wrap gap-2"
                            >
                                {aboutText.credentials.slice(0, 3).map((c) => (
                                    <li
                                        key={c}
                                        className="rounded-full border bg-card/70 px-3 py-1 text-xs text-muted-foreground backdrop-blur"
                                    >
                                        {c}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </Container>
            </section>

            <Section>
                <div className="grid items-center gap-9 md:grid-cols-[1fr_1.4fr]">
                    <Portrait
                        src={aboutText.photoUrl}
                        srcSet={aboutText.photoSrcSet}
                        sizes="(min-width: 768px) 280px, 220px"
                        className="mx-auto w-full max-w-55 md:max-w-70"
                    />
                    <div>
                        <Eyebrow>About me</Eyebrow>
                        <h2 className="mb-3 text-3xl">Hello, I am Wanjiru</h2>
                        <p className="mb-3">{aboutText.lead}</p>
                        <p className="mb-4 text-muted-foreground">
                            CPA(K), auditor and financial advisor with 12+ years
                            of experience.
                        </p>
                        <Button asChild variant="outline">
                            <Link href={about()}>Read my story →</Link>
                        </Button>
                    </div>
                </div>
            </Section>

            <Section>
                <h2 className="mb-5 text-3xl">Where I can help</h2>
                <div className="grid gap-4 md:grid-cols-3">
                    {expertise.map((e, i) => (
                        <Link
                            key={e.slug}
                            href={expertiseShow(e.slug)}
                            className={`group card-interactive flex flex-col overflow-hidden rounded-xl border bg-card ${
                                i === 0 ? 'md:row-span-2' : ''
                            } ${i === 3 ? 'md:col-span-2' : ''}`}
                        >
                            <div className={i === 0 ? 'h-40 md:h-64' : 'h-32'}>
                                <ExpertiseArt slug={e.slug} />
                            </div>
                            <div className="p-4">
                                <h3 className="text-xl">{e.title}</h3>
                                <p className="mb-2 text-muted-foreground">
                                    {e.summary}
                                </p>
                                <span className="font-semibold text-brand-strong">
                                    Explore →
                                </span>
                            </div>
                        </Link>
                    ))}
                </div>
            </Section>

            {services.length > 0 && (
                <Section alt>
                    <h2 className="mb-5 text-3xl">Popular services</h2>
                    <div className="grid gap-4 md:grid-cols-3">
                        {services.map((s) => (
                            <ServiceCard key={s.id} service={s} />
                        ))}
                    </div>
                    <p className="mt-4">
                        <Link
                            href={servicesIndex()}
                            className="text-brand-strong underline"
                        >
                            See all services →
                        </Link>
                    </p>
                </Section>
            )}

            {books.length > 0 && (
                <Section>
                    <h2 className="mb-5 text-3xl">Books and toolkits</h2>
                    <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                        {books.map((b) => (
                            <BookCard key={b.id} book={b} />
                        ))}
                    </div>
                    <p className="mt-4">
                        <Link
                            href={shopIndex()}
                            className="text-brand-strong underline"
                        >
                            Visit the shop →
                        </Link>
                    </p>
                </Section>
            )}

            {testimonials.length > 0 && (
                <Section>
                    <h2 className="mb-5 text-3xl">What clients say</h2>
                    <div className="grid gap-4 md:grid-cols-3">
                        {testimonials.map((t) => (
                            <blockquote
                                key={t.id}
                                className="rounded-lg border bg-card p-5"
                            >
                                <p className="mb-3">“{t.quote}”</p>
                                <b>{t.name}</b>
                                {t.role && (
                                    <div className="text-sm text-muted-foreground">
                                        {t.role}
                                    </div>
                                )}
                            </blockquote>
                        ))}
                    </div>
                </Section>
            )}

            {posts.length > 0 && (
                <Section>
                    <InsightsCarousel posts={posts} />
                </Section>
            )}

            <CtaBand />
        </>
    );
}
