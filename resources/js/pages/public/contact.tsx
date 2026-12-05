import { Seo } from '@/components/site/seo';
import { Form, Link } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import { Section } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useContact } from '@/lib/contact';
import { book } from '@/routes';
import { store } from '@/routes/contact';

export default function Contact() {
    const site = useContact();
    return (
        <>
            <Seo />
            <Section>
                <h1 className="mb-6 text-4xl">Contact</h1>
                <div className="grid gap-8 md:grid-cols-2">
                    <Form
                        {...store.form()}
                        resetOnSuccess
                        className="grid max-w-140 gap-4 rounded border bg-card p-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        autoComplete="name"
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        autoComplete="email"
                                        required
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="message">Message</Label>
                                    <Textarea
                                        id="message"
                                        name="message"
                                        rows={5}
                                        required
                                    />
                                    <InputError message={errors.message} />
                                </div>
                                <Button disabled={processing}>
                                    {processing && (
                                        <LoaderCircle className="animate-spin" />
                                    )}
                                    Send message
                                </Button>
                            </>
                        )}
                    </Form>

                    <div className="grid content-start gap-5">
                        <div>
                            <h2 className="mb-2 text-2xl">Westlands office</h2>
                            <address className="mb-3 not-italic">
                                {site.address}
                                <br />
                                {site.hours}
                            </address>
                            <ul className="mb-3 space-y-1">
                                <li>
                                    Phone:{' '}
                                    <a
                                        href={site.phoneHref}
                                        className="text-brand-strong underline underline-offset-4"
                                    >
                                        {site.phone}
                                    </a>
                                </li>
                                <li>
                                    Email:{' '}
                                    <a
                                        href={`mailto:${site.email}`}
                                        className="text-brand-strong underline underline-offset-4"
                                    >
                                        {site.email}
                                    </a>
                                </li>
                            </ul>
                            <p className="text-sm text-muted-foreground">
                                {site.replyTime} {site.replyHint} on WhatsApp.
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {site.icpak} · {site.kraPin}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <Button asChild variant="brand">
                                <Link href={book()}>Book a consultation</Link>
                            </Button>
                            <Button asChild>
                                <a
                                    href={site.whatsapp}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Chat on WhatsApp
                                </a>
                            </Button>
                            <Button asChild variant="outline">
                                <a href={site.phoneHref}>Call</a>
                            </Button>
                        </div>
                        <iframe
                            title={`Map: ${site.address}`}
                            src={`https://www.google.com/maps?q=${encodeURIComponent(site.address)}&output=embed`}
                            loading="lazy"
                            referrerPolicy="no-referrer-when-downgrade"
                            className="aspect-4/3 w-full rounded-xl border"
                        />
                    </div>
                </div>
            </Section>
        </>
    );
}
