export type Campaign = {
    id: number;
    subject: string;
    body: string;
    status: 'draft' | 'sent';
    statusLabel: string;
    recipientCount: number;
    sentAt: string | null;
    date: string;
};

export type Subscriber = {
    id: number;
    email: string;
    active: boolean;
    status: 'pending' | 'subscribed' | 'unsubscribed';
    date: string;
};
