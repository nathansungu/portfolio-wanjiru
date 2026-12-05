import { Seo } from '@/components/site/seo';
import { Link } from '@inertiajs/react';
import { Section } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { book } from '@/routes';
import { index } from '@/routes/expertise';
import type { Expertise } from '@/types/site';

export default function ExpertiseShow({ area }: { area: Expertise }) {
    return (
        <>
            <Seo />
            <Section>
                <p className="mb-3">
                    <Link
                        href={index()}
                        className="text-brand-strong underline underline-offset-4"
                    >
                        Back to expertise
                    </Link>
                </p>
                <h1 className="mb-2 text-4xl">{area.title}</h1>
                <p className="mb-8 text-lg">
                    {area.summary} {area.years} of hands-on experience.
                </p>

                <div className="grid gap-8 md:grid-cols-2">
                    <div>
                        <h2 className="mb-2 text-2xl">Experience</h2>
                        <ul className="mb-6 list-disc space-y-1 pl-5">
                            {area.experience.map((x) => (
                                <li key={x}>{x}</li>
                            ))}
                        </ul>
                        <h2 className="mb-2 text-2xl">Skills</h2>
                        <ul className="flex flex-wrap gap-1.5">
                            {area.skills.map((x) => (
                                <li
                                    key={x}
                                    className="rounded-full border bg-card px-3 py-0.5 text-sm"
                                >
                                    {x}
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div>
                        <h2 className="mb-2 text-2xl">What I offer</h2>
                        <ul className="mb-6 list-disc space-y-1 pl-5">
                            {area.offer.map((x) => (
                                <li key={x}>{x}</li>
                            ))}
                        </ul>
                        <Button asChild variant="brand">
                            <Link href={book()}>Book a session</Link>
                        </Button>
                    </div>
                </div>
            </Section>
        </>
    );
}
