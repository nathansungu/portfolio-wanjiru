import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { Section } from '@/components/site/container';
import { CtaBand } from '@/components/site/cta-band';
import { ExpertiseArt } from '@/components/site/expertise-art';
import { HowItWorks } from '@/components/site/how-it-works';
import type { Step } from '@/components/site/how-it-works';
import { PageHeader } from '@/components/site/page-header';
import { Seo } from '@/components/site/seo';
import { show } from '@/routes/expertise';
import type { Expertise } from '@/types/site';

const OFFER_PREVIEW = 2;

export default function ExpertiseIndex({
    expertise,
    steps,
    banner,
}: {
    expertise: Expertise[];
    steps: Step[];
    banner: { url: string | null; srcSet: string | null };
}) {
    return (
        <>
            <Seo />
            <PageHeader
                eyebrow="Expertise"
                title="Where I can help"
                intro="Four areas, one goal: numbers you understand, trust and can act on."
            />

            <Section>
                <div className="grid gap-5 sm:grid-cols-2">
                    {expertise.map((e, i) => (
                        <div
                            key={e.slug}
                            className="reveal"
                            style={{
                                animationRange: `entry ${(i % 2) * 12}% entry ${40 + (i % 2) * 12}%`,
                            }}
                        >
                            <ExpertiseCard area={e} />
                        </div>
                    ))}
                </div>
            </Section>

            {steps.length > 0 && (
                <Section alt>
                    <HowItWorks steps={steps} />
                </Section>
            )}

            <CtaBand
                title="Not sure where your problem fits?"
                text="Tell me what is going on in a free 30-minute call and I will point you the right way."
                imageUrl={banner.url}
                imageSrcSet={banner.srcSet}
            />
        </>
    );
}

function ExpertiseCard({ area }: { area: Expertise }) {
    return (
        <Link
            href={show(area.slug)}
            className="group card-interactive flex h-full flex-col overflow-hidden rounded-xl border bg-card hover:border-brand"
        >
            <div className="h-40 md:h-48">
                <ExpertiseArt slug={area.slug} />
            </div>
            <div className="flex flex-1 flex-col p-5">
                <div className="mb-1.5 flex flex-wrap items-baseline justify-between gap-x-3">
                    <h2 className="text-2xl">{area.title}</h2>
                    <span className="text-sm font-medium text-brand-strong">
                        {area.years}
                    </span>
                </div>
                <p className="mb-4 text-muted-foreground">{area.summary}</p>
                <ul className="mb-5 space-y-1.5 text-sm">
                    {area.offer.slice(0, OFFER_PREVIEW).map((x) => (
                        <li key={x} className="flex gap-2">
                            <Check className="mt-0.5 size-4 shrink-0 text-cta" />
                            {x}
                        </li>
                    ))}
                </ul>
                <span className="mt-auto font-semibold text-brand-strong">
                    Explore {area.title.toLowerCase()}{' '}
                    <span
                        aria-hidden
                        className="inline-block transition-transform group-hover:translate-x-1"
                    >
                        →
                    </span>
                </span>
            </div>
        </Link>
    );
}
