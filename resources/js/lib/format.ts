/** Formats whole Kenyan shillings, e.g. 6500 -> "KES 6,500". */
export const formatKes = (amount: number): string =>
    `KES ${amount.toLocaleString('en-KE')}`;

/** A stored 2547XXXXXXXX number as typed locally, e.g. "0712345678" ('' if none). */
export const localPhone = (normalized: string | null | undefined): string =>
    normalized ? `0${normalized.replace(/^254/, '')}` : '';
