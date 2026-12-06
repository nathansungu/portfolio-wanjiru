/** A row on the owner's Clients page (ClientData). */
export type Client = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    joined: string;
    /** false until they set a password from the invite. */
    active: boolean;
    ordersCount: number;
    requestsCount: number;
    appointmentsCount: number;
};
