export type Campaign = {
    id: number;
    subject: string;
    body: string;
    status: 'draft' | 'sent';
    statusLabel: string;
    recipientCount: number;
    sentAt: string | null;
    date: string;
    /** Sent campaigns: active subscribers who joined since it last went out. */
    newSubscribers: number | null;
    /** Last "send to new subscribers". */
    toppedUpAt: string | null;
};

export type Subscriber = {
    id: number;
    email: string;
    active: boolean;
    status: 'pending' | 'subscribed' | 'unsubscribed';
    date: string;
    canResendConfirmation: boolean;
};
