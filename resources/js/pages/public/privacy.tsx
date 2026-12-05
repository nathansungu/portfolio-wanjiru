import { Seo } from '@/components/site/seo';
import { Section } from '@/components/site/container';

export default function Privacy() {
    return (
        <>
            <Seo />
            <Section>
                <h1 className="mb-4 text-4xl">Privacy</h1>
                <p className="max-w-prose">
                    We collect only what we need to serve you, keep it secure,
                    and never sell it. Marketing emails are sent only to people
                    who subscribed, with an unsubscribe link in every message.
                    Sample text: replace with a policy reviewed under the Kenya
                    Data Protection Act.
                </p>
            </Section>
        </>
    );
}
