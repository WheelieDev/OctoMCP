import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import SiteFooter from '@/components/site-footer';
import type { SharedProps } from '@/types';

export default function AppShell({ children }: { children: ReactNode }) {
    const { auth } = usePage<SharedProps>().props;

    return (
        <div className="min-h-screen bg-night bg-[radial-gradient(ellipse_at_top,_var(--color-deep),_var(--color-night)_70%)] px-4 py-10 text-white">
            <div className="mx-auto max-w-2xl">
                <header className="mb-8 flex items-center justify-between">
                    <Link href="/" className="text-2xl font-semibold tracking-tight">
                        Octo<span className="text-pink">MCP</span>
                    </Link>
                    <div className="flex items-center gap-4 text-sm text-lavender">
                        <span>{auth.user?.email}</span>
                        <Link href="/logout" method="post" as="button" className="text-pink hover:text-pink-light">
                            Log out
                        </Link>
                    </div>
                </header>

                {children}

                <SiteFooter />
            </div>
        </div>
    );
}
