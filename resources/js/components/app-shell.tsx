import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import Logo from '@/components/logo';
import SiteFooter from '@/components/site-footer';
import { pageClasses } from '@/components/ui';
import type { SharedProps } from '@/types';

export default function AppShell({ children }: { children: ReactNode }) {
    const { auth } = usePage<SharedProps>().props;

    return (
        <div className={pageClasses}>
            <div className="mx-auto max-w-2xl">
                <header className="mb-8 flex items-center justify-between">
                    <Logo />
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
