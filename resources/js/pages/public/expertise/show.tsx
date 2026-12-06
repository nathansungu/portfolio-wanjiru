import { Link } from '@inertiajs/react';
import { ArrowLeft, Check } from 'lucide-react';
import { Eyebrow, Section } from '@/components/site/container';
import { CtaBand } from '@/components/site/cta-band';
import { ExpertiseArt } from '@/components/site/expertise-art';
import { PageHeader } from '@/components/site/page-header';
import { Seo } from '@/components/site/seo';
import { ServiceCard } from '@/components/site/service-card';
import { Button } from '@/components/ui/button';
import { book } from '@/routes';
import { index, show } from '@/routes/expertise';
import type { Service } from '@/types/services';
import type { Expertise } from '@/types/site';

/**
 * One area as a pitch: what I do for you, why you can trust me, the services
 * you can request, then the other areas and a call to action.
 */
export default function ExpertiseShow({
    area,
    services,
    others,
    banner,
}: {
    area: Expertise;
    services: Service[];
    others: Expertise[];
    banner: { url: string | null; srcSet: string | null };
}) {
    return (
        <>
            <Seo />
            <PageHeader
                before={
                    <Link
                        href={index()}
                        className="inline-flex items-center gap-1.5 text-sm text-brand-strong underline-offset-4 hover:underline"
                    >
                        <ArrowLeft className="size-4" />
                        All expertise
                    </Link>
                }
                eyebrow={`${area.years} hands-on`}
                title={area.title}
                intro={area.summary}
                actions={
                    <>
                        <Button asChild variant="brand" size="lg">
                            <Link href={book()}>Book a consultation</Link>
                        </Button>
                        {services.length > 0 && (
                            <Button asChild variant="outline" size="lg">
                                <a href="#services">See related services</a>
                            </Button>
                        )}
                    </>
                }
                aside={
                    <div className="relative">
                        <div
                            aria-hidden
                            className="absolute inset-0 translate-x-3 translate-y-3 rotate-2 rounded-2xl bg-cta/40"
                        />
                        <div className="art-play art-idle relative aspect-[200/130] overflow-hidden rounded-2xl shadow-xl">
                            <ExpertiseArt slug={area.slug} />
                        </div>
                    </div>
                }
            />

            <Section>
                <Eyebrow>What I offer</Eyebrow>
                <h2 className="mb-6 text-3xl">What I can do for you</h2>
                <ul className="grid gap-3 sm:grid-cols-2">
                    {area.offer.map((x) => (
                        <li
                            key={x}
                            className="flex items-start gap-3 rounded-xl border bg-card p-4"
                        >
                            <span className="grid size-7 shrink-0 place-items-center rounded-full bg-brand/10 text-brand-strong">
                                <Check className="size-4" />
                            </span>
                            <span className="pt-0.5 font-medium">{x}</span>
                        </li>
                    ))}
                </ul>
            </Section>

            <Section alt>
                <div className="grid gap-8 md:grid-cols-[1fr_1.6fr] md:gap-12">
                    <div>
                        <Eyebrow>Experience</Eyebrow>
                        <h2 className="mb-3 text-3xl">Why you can trust me</h2>
                        <p className="font-serif text-5xl font-semibold text-primary">
                            {area.years}
                        </p>
                        <p className="text-muted-foreground">
                            of hands-on work in {area.title.toLowerCase()}
                        </p>
                    </div>
                    <div>
                        <ul className="mb-6 space-y-3">
                            {area.experience.map((x) => (
                                <li
                                    key={x}
                                    className="rounded-r-lg border-l-4 border-brand bg-background px-4 py-3"
                                >
                                    {x}
                                </li>
                            ))}
                        </ul>
                        <h3 className="mb-2 text-lg">Skills</h3>
                        <ul className="flex flex-wrap gap-2">
                            {area.skills.map((x) => (
                                <li
                                    key={x}
                                    className="rounded-full border bg-background px-3 py-1 text-sm"
                                >
                                    {x}
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>
            </Section>

            {services.length > 0 && (
                <Section id="services" className="scroll-mt-20">
                    <Eyebrow>Services</Eyebrow>
                    <h2 className="mb-2 text-3xl">Request a related service</h2>
                    <p className="mb-6 max-w-prose text-muted-foreground">
                        Ready-made services in this area that you can request
                        online and track in your account.
                    </p>
                    <div className="grid gap-4 md:grid-cols-3">
                        {services.map((s) => (
                            <ServiceCard key={s.id} service={s} />
                        ))}
                    </div>
                </Section>
            )}

            {others.length > 0 && (
                <Section alt={services.length > 0}>
                    <h2 className="mb-5 text-3xl">Other ways I can help</h2>
                    <div className="grid gap-4 sm:grid-cols-3">
                        {others.map((o) => (
                            <Link
                                key={o.slug}
                                href={show(o.slug)}
                                className="group card-interactive flex flex-col overflow-hidden rounded-xl border bg-card hover:border-brand"
                            >
                                <div className="h-28">
                                    <ExpertiseArt slug={o.slug} />
                                </div>
                                <div className="p-4">
                                    <h3 className="text-lg">{o.title}</h3>
                                    <p className="mb-2 text-sm text-muted-foreground">
                                        {o.summary}
                                    </p>
                                    <span className="text-sm font-semibold text-brand-strong">
                                        Explore →
                                    </span>
                                </div>
                            </Link>
                        ))}
                    </div>
                </Section>
            )}

            <CtaBand
                title={`Talk to me about ${area.title.toLowerCase()}`}
                text="Book a free 30-minute intro call. No obligation."
                imageUrl={banner.url}
                imageSrcSet={banner.srcSet}
            />
        </>
    );
}
