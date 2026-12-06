export type Book = {
    id: number;
    slug: string;
    title: string;
    category: string;
    description: string;
    priceKes: number;
    pages: number;
    coverColor: string;
    inclusions: string[];
    published: boolean;
    hasFile: boolean;
    owned: boolean;
    inCart: boolean;
    /** Uploaded cover image; null = the cover is drawn from coverColor. */
    coverUrl: string | null;
    coverSrcSet: string | null;
};

export type Order = {
    id: number;
    reference: string;
    totalKes: number;
    method: string;
    status: OrderStatus;
    statusLabel: string;
    date: string;
    items: { title: string; priceKes: number }[];
    customerName: string;
    customerEmail: string;
    phone: string | null;
    failureReason: string | null;
    receipt: string | null;
    paymentReference: string | null;
    /** Owner-only: always null in the client portal. */
    notes: string | null;
    /** Owner-only: name of the owner who created the order or recorded its payment. */
    recordedBy: string | null;
    canCheckPayment: boolean;
};

export type OrderStatus = 'pending' | 'paid' | 'failed' | 'cancelled';

export type Option = { value: string; label: string };

export type BookOption = { id: number; title: string; priceKes: number };

/** A client in the owner's client search (ClientOptionData). phone is 2547XXXXXXXX. */
export type ClientOption = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
};
