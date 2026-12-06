export type Service = {
    id: number;
    slug: string;
    name: string;
    description: string;
    /** null when the owner hides prices from visitors and clients. */
    priceKes: number | null;
    turnaround: string;
    inclusions: string[];
    published: boolean;
};

export type RequestStatus =
    | 'submitted'
    | 'in_review'
    | 'in_progress'
    | 'completed';

export type ServiceRequest = {
    id: number;
    serviceName: string;
    /** null when the owner hides prices from clients. */
    priceKes: number | null;
    clientName: string;
    clientEmail: string;
    notes: string | null;
    status: RequestStatus;
    statusLabel: string;
    date: string;
    /** The owner opened it on the client's behalf. */
    addedByOwner: boolean;
};

export type RequestStatusOption = {
    value: RequestStatus;
    label: string;
};

/** A service in the owner's "new request" picker (ServiceOptionData). */
export type ServiceOption = {
    id: number;
    name: string;
    priceKes: number;
    published: boolean;
};
