import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import Logo from '@/components/logo';
import SiteFooter from '@/components/site-footer';
import { cardClasses, pageClasses } from '@/components/ui';

/**
 * The centred card that the log in and sign up pages share.
 */
export default function AuthLayout({ title, footer, children }: { title: string; footer: ReactNode; children: ReactNode }) {
    return (
        <>
            <Head title={title} />
            <main className={`${pageClasses} flex items-center justify-center`}>
                <div className="w-full max-w-sm">
                    <Logo className="mb-8 block text-center" />

                    <div className={cardClasses}>
                        <h1 className="mb-6 text-xl font-semibold">{title}</h1>
                        {children}
                    </div>

                    <p className="mt-6 text-center text-sm text-lavender">{footer}</p>

                    <SiteFooter />
                </div>
            </main>
        </>
    );
}
