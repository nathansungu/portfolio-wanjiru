import { Seo } from '@/components/site/seo';
import { Link } from '@inertiajs/react';
import { Section } from '@/components/site/container';
import { show } from '@/routes/expertise';
import type { Expertise } from '@/types/site';

export default function ExpertiseIndex({
    expertise,
}: {
    expertise: Expertise[];
}) {
    return (
        <>
            <Seo />
            <Section>
                <h1 className="mb-6 text-4xl">Expertise</h1>
                <div className="space-y-3">
                    {expertise.map((e) => (
                        <Link
                            key={e.slug}
                            href={show(e.slug)}
                            className="card-interactive block rounded border border-l-[5px] border-l-brand-strong bg-card px-4.5 py-4 hover:border-l-brand"
                        >
                            <h2 className="mb-1 text-xl">{e.title}</h2>
                            <p className="text-muted-foreground">{e.summary}</p>
                        </Link>
                    ))}
                </div>
            </Section>
        </>
    );
}
