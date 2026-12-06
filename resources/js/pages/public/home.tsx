import { Link } from '@inertiajs/react';
import { Eyebrow, Section } from '@/components/site/container';
import { CtaBand } from '@/components/site/cta-band';
import { ExpertiseArt } from '@/components/site/expertise-art';
import { FeaturedBook } from '@/components/site/featured-book';
import { Hero } from '@/components/site/hero';
import { HowItWorks } from '@/components/site/how-it-works';
import type { Step } from '@/components/site/how-it-works';
import type { NextSlot } from '@/components/site/hero';
import { InsightsCarousel } from '@/components/site/insights-carousel';
import { SectorsStrip } from '@/components/site/sectors-strip';
import { Seo } from '@/components/site/seo';
import { ServiceCard } from '@/components/site/service-card';
import { TestimonialsCarousel } from '@/components/site/testimonials-carousel';
import { Button } from '@/components/ui/button';
import { about, book } from '@/routes';
import { show as expertiseShow } from '@/routes/expertise';
import { index as servicesIndex } from '@/routes/services';
import type { Post } from '@/types/blog';
import type { Service } from '@/types/services';
import type { Book as BookType } from '@/types/shop';
import type { Expertise, Stat, Testimonial } from '@/types/site';

export default function Home({
    expertise,
    about: aboutText,
    testimonials,
    nextSlot,
    services,
    posts,
    featuredBook,
}: {
    expertise: Expertise[];
    about: {
        lead: string;
        photoUrl: string | null;
        photoSrcSet: string | null;
        bannerUrl: string | null;
        bannerSrcSet: string | null;
        stats: Stat[];
        credentials: string[];
        steps: Step[];
    };
    testimonials: Testimonial[];
    nextSlot: NextSlot | null;
    services: Service[];
    posts: Post[];
    featuredBook: BookType | null;
}) {
    return (
        <>
            <Seo />

            <Hero
                photoUrl={aboutText.photoUrl}
                photoSrcSet={aboutText.photoSrcSet}
                stats={aboutText.stats}
                nextSlot={nextSlot}
            />

            <SectorsStrip />

            {/* The photo now lives in the hero, so About is a short story strip. */}
            <Section>
                {/* Stacked at every size, like on a phone: title above the text, left-aligned. */}
                <div className="grid max-w-3xl gap-4">
                    <div>
                        <Eyebrow>About me</Eyebrow>
                        <h2 className="text-3xl md:text-4xl">
                            Hello, I am Wanjiru
                        </h2>
                    </div>
                    <div>
                        <p className="mb-4 text-lg">{aboutText.lead}</p>
                        {aboutText.credentials.length > 0 && (
                            <ul
                                aria-label="Credentials"
                                className="mb-5 flex flex-wrap gap-2"
                            >
                                {aboutText.credentials.slice(0, 4).map((c) => (
                                    <li
                                        key={c}
                                        className="rounded-full border bg-card px-3 py-1 text-xs text-muted-foreground"
                                    >
                                        {c}
                                    </li>
                                ))}
                            </ul>
                        )}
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

            {aboutText.steps.length > 0 && (
                <Section alt>
                    <HowItWorks steps={aboutText.steps} />
                </Section>
            )}

            {testimonials.length > 0 && (
                <Section>
                    <h2 className="mb-6 text-center text-3xl">
                        What clients say
                    </h2>
                    <TestimonialsCarousel testimonials={testimonials} />
                </Section>
            )}

            {services.length > 0 && (
                <Section alt>
                    <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
                        <div className="max-w-2xl">
                            <Eyebrow>Services</Eyebrow>
                            <h2 className="mb-2 text-3xl md:text-4xl">
                                Request a service online
                            </h2>
                            <p className="text-muted-foreground">
                                Clear scope and turnaround. I confirm the fee
                                with you before any work starts, and you track
                                progress in your account.
                            </p>
                        </div>
                        <Link
                            href={servicesIndex()}
                            className="font-semibold text-brand-strong underline underline-offset-4"
                        >
                            See all services →
                        </Link>
                    </div>
                    <div className="grid gap-4 md:grid-cols-3">
                        {services.map((s, i) => (
                            // Cards rise one after another as they scroll in.
                            <div
                                key={s.id}
                                className="reveal"
                                style={{
                                    animationRange: `entry ${i * 12}% entry ${40 + i * 12}%`,
                                }}
                            >
                                <ServiceCard service={s} />
                            </div>
                        ))}
                    </div>
                    <p className="mt-6 text-center text-muted-foreground">
                        Not sure which you need?{' '}
                        <Link
                            href={book()}
                            className="font-semibold text-brand-strong underline underline-offset-4"
                        >
                            Book a free intro call
                        </Link>
                    </p>
                </Section>
            )}

            {featuredBook && (
                <Section>
                    <FeaturedBook book={featuredBook} />
                </Section>
            )}

            {posts.length > 0 && (
                <Section>
                    <InsightsCarousel posts={posts} />
                </Section>
            )}

            <CtaBand
                imageUrl={aboutText.bannerUrl}
                imageSrcSet={aboutText.bannerSrcSet}
            />
        </>
    );
}
