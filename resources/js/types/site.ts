export type Expertise = {
    slug: string;
    title: string;
    summary: string;
    years: string;
    experience: string[];
    skills: string[];
    offer: string[];
};

export type About = {
    lead: string;
    photoUrl: string | null;
    photoSrcSet: string | null;
    story: string[];
    credentials: string[];
    stats: Stat[];
    journey: { year: string; title: string; text: string }[];
    principles: { title: string; text: string }[];
};

/** Mirrors App\DTOs\Testimonials\TestimonialData. */
export type Testimonial = {
    id: number;
    quote: string;
    name: string;
    role: string;
    published: boolean;
};

export type Stat = { value: string; label: string };
