import { Head, Link, usePage } from '@inertiajs/react';

import type { SharedProps } from '@/types';

export default function Welcome() {
    const { auth } = usePage<SharedProps>().props;

    return (
        <>
            <Head title="Welcome" />
            <main className="flex min-h-screen flex-col items-center justify-center gap-4 bg-night bg-[radial-gradient(ellipse_at_top,_var(--color-deep),_var(--color-night)_70%)] text-white">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Energy<span className="text-pink">MCP</span>
                </h1>

                <div className="flex items-center gap-4 text-sm text-lavender">
                    <span>Signed in as {auth.user?.name}</span>
                    <Link href="/logout" method="post" as="button" className="text-pink underline hover:text-pink-light">
                        Log out
                    </Link>
                </div>
            </main>
        </>
    );
}
