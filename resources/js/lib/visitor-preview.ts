import { router, usePage } from '@inertiajs/react';
import { useEffect, useSyncExternalStore } from 'react';

/**
 * "View site" for signed-in users: `/?preview=public` opens the public pages
 * with the visitor header and footer instead of the dashboard shell. The flag
 * lives in sessionStorage, so it sticks while browsing in that tab only and
 * the dashboard tab is unaffected. HomeController lets `?preview=public`
 * through its signed-in redirect.
 */
const KEY = 'visitor-preview';
export const VISITOR_PREVIEW_URL = '/?preview=public';

const listeners = new Set<() => void>();
const subscribe = (cb: () => void) => {
    listeners.add(cb);

    return () => listeners.delete(cb);
};
const stored = () => sessionStorage.getItem(KEY) === '1';

export function useVisitorPreview() {
    const { url } = usePage();
    const [path, query = ''] = url.split('?');
    const fromUrl = new URLSearchParams(query).get('preview') === 'public';
    const active = useSyncExternalStore(subscribe, stored, () => false);

    useEffect(() => {
        if (fromUrl && !stored()) {
            sessionStorage.setItem(KEY, '1');
            listeners.forEach((l) => l());
        }
    }, [fromUrl]);

    // The server sends signed-in users from "/" to their dashboard unless the
    // preview flag is in the URL, so keep it on every visit to the home page.
    useEffect(() => {
        if (!active && !fromUrl) {
            return;
        }

        return router.on('before', (event) => {
            const target = event.detail.visit.url;

            if (
                stored() &&
                target.pathname === '/' &&
                target.searchParams.get('preview') !== 'public'
            ) {
                event.preventDefault();
                router.visit(VISITOR_PREVIEW_URL);
            }
        });
    }, [active, fromUrl]);

    const exit = () => {
        sessionStorage.removeItem(KEY);
        listeners.forEach((l) => l());
        router.visit(path || '/');
    };

    return { active: active || fromUrl, exit };
}
