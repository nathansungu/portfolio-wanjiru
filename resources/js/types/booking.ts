export type AppointmentTypeOption = {
    value: string;
    label: string;
    duration: number;
};

export type MeetingModeOption = {
    value: string;
    label: string;
};

export type BookingDay = {
    date: string;
    label: string;
    hasFree: boolean;
};

export type BookingSlot = {
    time: string;
    available: boolean;
};

export type Appointment = {
    id: number;
    type: string;
    durationMinutes: number;
    mode: string;
    when: string;
    date: string;
    time: string;
    status: 'confirmed' | 'cancelled' | 'completed';
    statusLabel: string;
    name: string;
    email: string;
    phone: string | null;
    notes: string | null;
    canCancel: boolean;
    calendarUrl: string;
    /** The owner booked it on the client's behalf. */
    addedByOwner: boolean;
};

export type AvailabilityRule = {
    dayOfWeek: number;
    label: string;
    enabled: boolean;
    startHour: number;
    endHour: number;
};

export type BlockedDate = {
    id: number;
    date: string;
    label: string;
};
