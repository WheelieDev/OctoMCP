import { Head, Link, usePage } from '@inertiajs/react';

import SiteFooter from '@/components/site-footer';
import { primaryButtonClasses, secondaryButtonClasses } from '@/components/ui';
import type { SharedProps } from '@/types';

const features = [
    { title: 'Usage & costs', body: 'Ask how much energy you used and what it cost, day by day or half-hour by half-hour.' },
    { title: 'Live readings', body: 'See what your home is using right now if you have an Octopus Home Mini.' },
    { title: 'Tariffs & bills', body: 'Check your prices, balance and bills, and whether another tariff would be cheaper.' },
];

export default function Welcome() {
    const { auth } = usePage<SharedProps>().props;

    return (
        <>
            <Head title="Ask Claude or ChatGPT about your Octopus Energy account" />
            <main className="min-h-screen bg-night bg-[radial-gradient(ellipse_at_top,_var(--color-deep),_var(--color-night)_70%)] px-4 py-10 text-white">
                <div className="mx-auto max-w-3xl">
                    <header className="flex items-center justify-between">
                        <p className="text-2xl font-semibold tracking-tight">
                            Octo<span className="text-pink">MCP</span>
                        </p>
                        {auth.user ? (
                            <Link href="/settings" className={secondaryButtonClasses}>
                                Settings
                            </Link>
                        ) : (
                            <Link href="/login" className={secondaryButtonClasses}>
                                Log in
                            </Link>
                        )}
                    </header>

                    <section className="py-24 text-center">
                        <p className="mb-6 inline-block rounded-full border border-pink/40 bg-pink/10 px-3 py-1 text-xs font-medium text-pink-light">
                            Unofficial · Not affiliated with Octopus Energy
                        </p>
                        <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                            Ask <span className="text-pink">Claude</span> or <span className="text-pink">ChatGPT</span> about your Octopus Energy
                            account
                        </h1>
                        <p className="mx-auto mt-6 max-w-xl text-lg text-lavender">
                            OctoMCP connects your Octopus account to AI assistants like Claude, so you can ask about
                            your meters, usage, costs and bills in plain English.
                        </p>
                        <div className="mt-10">
                            <Link href={auth.user ? '/settings' : '/register'} className={primaryButtonClasses}>
                                {auth.user ? 'Go to settings' : 'Create a free account'}
                            </Link>
                        </div>
                    </section>

                    <section className="grid gap-4 sm:grid-cols-3">
                        {features.map((feature) => (
                            <div key={feature.title} className="rounded-2xl border border-line bg-panel/80 p-6">
                                <h2 className="font-semibold">{feature.title}</h2>
                                <p className="mt-2 text-sm text-lavender">{feature.body}</p>
                            </div>
                        ))}
                    </section>

                    <SiteFooter />
                </div>
            </main>
        </>
    );
}
