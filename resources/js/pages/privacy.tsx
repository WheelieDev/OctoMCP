import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import SiteFooter from '@/components/site-footer';

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="mt-8">
            <h2 className="text-lg font-semibold">{title}</h2>
            <div className="mt-2 space-y-2 text-lavender">{children}</div>
        </section>
    );
}

export default function Privacy() {
    return (
        <>
            <Head title="Privacy" />
            <main className="min-h-screen bg-night bg-[radial-gradient(ellipse_at_top,_var(--color-deep),_var(--color-night)_70%)] px-4 py-10 text-white">
                <div className="mx-auto max-w-2xl">
                    <Link href="/" className="text-2xl font-semibold tracking-tight">
                        Octo<span className="text-pink">MCP</span>
                    </Link>

                    <h1 className="mt-10 text-3xl font-semibold tracking-tight">Privacy</h1>
                    <p className="mt-3 text-lavender">
                        OctoMCP lets AI assistants answer questions about your Octopus Energy account. This page explains
                        what that involves.
                    </p>

                    <Section title="What we store">
                        <ul className="list-disc space-y-1 pl-5">
                            <li>Your name, email address and password (stored as a one-way hash).</li>
                            <li>Your Octopus API key and account number, encrypted.</li>
                            <li>The meters you chose: their type, MPAN or MPRN and serial number.</li>
                            <li>Sign-in tokens for each AI assistant you connect.</li>
                        </ul>
                        <p>
                            We don't keep your energy readings, bills or payments. They are fetched from Octopus when your
                            assistant asks for them. Some account details, such as your tariffs and devices, are cached for
                            a short time so answers come back quicker.
                        </p>
                    </Section>

                    <Section title="How it's used">
                        <p>
                            Your API key is used only to read your account from Octopus when you, through an assistant
                            you've connected, ask a question. OctoMCP never changes anything on your Octopus account, and
                            we don't sell or share your data.
                        </p>
                        <p>
                            Answers go to the assistant you asked, such as Claude or ChatGPT, and are handled under that
                            provider's own privacy policy.
                        </p>
                    </Section>

                    <Section title="Your control">
                        <p>
                            You can change your Octopus details or meters at any time in Settings. You can also revoke
                            access by generating a new API key in your Octopus account, which stops the old one working.
                        </p>
                        <p>
                            Deleting your account in Settings removes everything above straight away, including every
                            assistant's access.
                        </p>
                    </Section>

                    <SiteFooter />
                </div>
            </main>
        </>
    );
}
