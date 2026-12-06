import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { campaignActions, plural } from '@/components/admin/campaign-actions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/promotions';
import type { Campaign } from '@/types/newsletter';

/**
 * Read-only campaign: a preview for drafts, the record of what went out for
 * sent ones. The body was sanitized (HtmlSanitizer) before it was stored.
 */
export default function ShowCampaign({
    campaign: c,
    activeCount,
}: {
    campaign: Campaign;
    activeCount: number;
}) {
    const draft = c.status === 'draft';
    const actions = campaignActions(c, activeCount, { onShowPage: true });

    return (
        <>
            <Head title={c.subject} />
            <p className="mb-3">
                <Link
                    href={index()}
                    className="inline-flex items-center gap-1.5 text-sm text-brand-strong underline-offset-4 hover:underline"
                >
                    <ArrowLeft className="size-4" />
                    All campaigns
                </Link>
            </p>

            <div className="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 className="mb-1 text-3xl">{c.subject}</h1>
                    <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                        <Badge variant={draft ? 'outline' : 'secondary'}>
                            {c.statusLabel}
                        </Badge>
                        {draft ? (
                            <span>
                                Preview. Will go to{' '}
                                {plural(activeCount, 'active subscriber')}.
                            </span>
                        ) : (
                            <span>
                                Sent {c.sentAt} to{' '}
                                {plural(c.recipientCount, 'recipient')}
                                {c.toppedUpAt &&
                                    ` · last sent to new subscribers ${c.toppedUpAt}`}
                            </span>
                        )}
                    </div>
                </div>
            </div>

            <div className="mb-6 flex flex-wrap gap-2">
                {actions.map((a) => {
                    const Icon = a.icon;
                    const body = (
                        <>
                            <Icon />
                            {a.label}
                        </>
                    );

                    return a.href ? (
                        <Button key={a.label} asChild variant="outline">
                            <Link href={a.href}>{body}</Link>
                        </Button>
                    ) : (
                        <Button
                            key={a.label}
                            variant={a.destructive ? 'ghost' : 'outline'}
                            className={
                                a.destructive ? 'text-destructive' : undefined
                            }
                            disabled={a.disabled}
                            onClick={a.onSelect}
                        >
                            {body}
                        </Button>
                    );
                })}
            </div>

            {/* Roughly how the email looks in an inbox. */}
            <div className="rounded-xl border bg-muted/40 p-4 md:p-8">
                <article className="mx-auto max-w-150 rounded-md bg-card p-6 text-card-foreground shadow-sm md:p-8">
                    <h2 className="mb-4 font-sans text-xl font-bold">
                        {c.subject}
                    </h2>
                    <div
                        className="rich-text"
                        dangerouslySetInnerHTML={{ __html: c.body }}
                    />
                </article>
                <p className="mx-auto mt-4 max-w-150 text-center text-xs text-muted-foreground">
                    Each subscriber&rsquo;s copy ends with their own unsubscribe
                    link.
                </p>
            </div>
        </>
    );
}
