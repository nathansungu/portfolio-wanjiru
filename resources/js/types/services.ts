export type Service = {
    id: number;
    slug: string;
    name: string;
    description: string;
    priceKes: number;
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
    priceKes: number;
    clientName: string;
    clientEmail: string;
    notes: string | null;
    status: RequestStatus;
    statusLabel: string;
    date: string;
};

export type RequestStatusOption = {
    value: RequestStatus;
    label: string;
};
