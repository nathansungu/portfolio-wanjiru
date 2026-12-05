import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';

/** Settings pages are reached from the Account group in the sidebar, so there is no sub-menu here. */
export default function SettingsLayout({ children }: PropsWithChildren) {
    return (
        <div className="max-w-2xl">
            <Heading
                title="Settings"
                description="Manage your profile and account settings"
            />
            <section className="space-y-12">{children}</section>
        </div>
    );
}
