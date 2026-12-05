/** First focusable element on every page: lets keyboard users jump past the navigation. */
export function SkipLink() {
    return (
        <a
            href="#main"
            className="sr-only z-50 rounded-md bg-cta px-4 py-2 font-semibold text-cta-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
        >
            Skip to content
        </a>
    );
}
