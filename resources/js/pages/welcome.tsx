import { Head, Link, usePage } from '@inertiajs/react';

import type { SharedProps } from '@/types';

export default function Welcome() {
    const { auth } = usePage<SharedProps>().props;

    return (
        <>
            <Head title="Welcome" />
            <main className="flex min-h-screen flex-col items-center justify-center gap-4 bg-neutral-50 text-neutral-900 dark:bg-neutral-950 dark:text-neutral-100">
                <h1 className="text-2xl font-semibold">EnergyMCP</h1>

                {auth.user ? (
                    <div className="flex items-center gap-4 text-sm">
                        <span>Signed in as {auth.user.name}</span>
                        <Link href="/logout" method="post" as="button" className="underline">
                            Log out
                        </Link>
                    </div>
                ) : (
                    <Link href="/login" className="text-sm underline">
                        Log in
                    </Link>
                )}
            </main>
        </>
    );
}
