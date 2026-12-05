/** Formats whole Kenyan shillings, e.g. 6500 -> "KES 6,500". */
export const formatKes = (amount: number): string =>
    `KES ${amount.toLocaleString('en-KE')}`;
