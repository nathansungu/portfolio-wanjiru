import { Seo } from '@/components/site/seo';
import { Link } from '@inertiajs/react';
import { Container, Eyebrow, Section } from '@/components/site/container';
import { CtaBand } from '@/components/site/cta-band';
import { Portrait } from '@/components/site/portrait';
import { Button } from '@/components/ui/button';
import { useContact } from '@/lib/contact';
import { book } from '@/routes';
import type { About } from '@/types/site';

export default function AboutPage({ about }: { about: About }) {
    const site = useContact();
    return (
        <>
            <Seo />

            <section className="pt-10 pb-12">
                <Container className="grid items-start gap-9 md:grid-cols-[1fr_1.5fr]">
                    <Portrait
                        src={about.photoUrl}
                        srcSet={about.photoSrcSet}
                        sizes="(min-width: 768px) 380px, 260px"
                        priority
                        className="mx-auto max-w-65 md:max-w-95"
                    />
                    <div>
                        <Eyebrow>About me</Eyebrow>
                        <h1 className="mb-3 text-4xl md:text-5xl">
                            {site.name}
                        </h1>
                        <p className="mb-4 text-lg">{about.lead}</p>
                        {about.story.map((p) => (
                            <p key={p} className="mb-4 max-w-prose">
                                {p}
                            </p>
                        ))}
                        <div className="mt-6 flex flex-wrap gap-3">
                            <Button asChild variant="brand" size="lg">
                                <Link href={book()}>Book a consultation</Link>
                            </Button>
                            <Button asChild variant="outline" size="lg">
                                <a
                                    href={site.whatsapp}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Message me on WhatsApp
                                </a>
                            </Button>
                        </div>
                    </div>
                </Container>
            </section>

            <Section alt>
                <h2 className="mb-4 text-3xl">Credentials</h2>
                <ul className="flex flex-wrap gap-2.5">
                    {about.credentials.map((c) => (
                        <li
                            key={c}
                            className="rounded-md border border-l-4 border-l-brand bg-background px-3.5 py-2.5 text-sm font-semibold"
                        >
                            {c}
                        </li>
                    ))}
                </ul>
            </Section>

            <Section>
                <h2 className="mb-5 text-3xl">My journey</h2>
                <ol className="ml-1.5 max-w-180 border-l-[3px] border-brand pl-6">
                    {about.journey.map((j) => (
                        <li key={j.year} className="relative mb-6 last:mb-0">
                            <span className="absolute top-1.5 -left-8.25 size-3 rounded-full bg-primary" />
                            <b className="text-brand-strong">{j.year}</b>
                            <h3 className="text-xl">{j.title}</h3>
                            <p className="text-muted-foreground">{j.text}</p>
                        </li>
                    ))}
                </ol>
            </Section>

            <Section alt>
                <h2 className="mb-5 text-3xl">How I work</h2>
                <div className="grid gap-5 md:grid-cols-3">
                    {about.principles.map((p, i) => (
                        <div
                            key={p.title}
                            className="rounded-b-lg border-t-[3px] border-brand bg-background p-5"
                        >
                            <span className="mb-2.5 grid size-10 place-items-center rounded-full bg-primary font-serif text-xl font-semibold text-primary-foreground">
                                {i + 1}
                            </span>
                            <h3 className="text-xl">{p.title}</h3>
                            <p className="text-muted-foreground">{p.text}</p>
                        </div>
                    ))}
                </div>
            </Section>

            <CtaBand
                title="Let us talk about your business"
                text="Book a free 30-minute intro call. No obligation."
            />
        </>
    );
}
