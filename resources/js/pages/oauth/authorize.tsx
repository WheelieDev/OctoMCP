import { Head, Link } from '@inertiajs/react';

import AppShell from '@/components/app-shell';
import { cardClasses, primaryButtonClasses, secondaryButtonClasses } from '@/components/ui';

interface Props {
    client: { id: string; name: string };
    redirectHost: string;
    scopes: string[];
    authToken: string;
    csrfToken: string;
    hasConnectedOctopus: boolean;
}

/**
 * Passport's consent screen. The forms are plain HTML posts, not Inertia
 * visits, because approving redirects the browser off-site to the MCP client.
 */
export default function Authorize({ client, redirectHost, scopes, authToken, csrfToken, hasConnectedOctopus }: Props) {
    const hiddenFields = (
        <>
            <input type="hidden" name="_token" value={csrfToken} />
            <input type="hidden" name="client_id" value={client.id} />
            <input type="hidden" name="auth_token" value={authToken} />
        </>
    );

    return (
        <AppShell>
            <Head title={`Authorise ${client.name}`} />

            <section className={cardClasses}>
                <h1 className="text-xl font-semibold">
                    Allow <span className="text-pink">{client.name}</span> to use EnergyMCP?
                </h1>
                <p className="mt-2 text-sm text-lavender">
                    It will be able to read your Octopus meters, consumption and tariffs through EnergyMCP. It never
                    sees your Octopus API key.
                </p>

                {scopes.length > 0 && (
                    <ul className="mt-5 space-y-2 text-sm">
                        {scopes.map((scope) => (
                            <li key={scope} className="flex items-center gap-2">
                                <span className="text-pink">●</span> {scope}
                            </li>
                        ))}
                    </ul>
                )}

                <p className="mt-5 rounded-lg border border-line bg-deep/60 px-4 py-3 text-sm text-lavender">
                    You will be sent back to <span className="font-medium break-all text-white">{redirectHost}</span>.
                    Only continue if you started connecting {client.name} yourself.
                </p>

                {!hasConnectedOctopus && (
                    <p className="mt-4 rounded-lg border border-pink/40 bg-pink/10 px-4 py-3 text-sm text-pink-light">
                        You have not connected your Octopus account yet, so there will be nothing to read.{' '}
                        <Link href="/setup/connect" className="underline">
                            Connect it first
                        </Link>
                        .
                    </p>
                )}

                <div className="mt-6 flex justify-end gap-3">
                    <form method="post" action="/oauth/authorize">
                        <input type="hidden" name="_method" value="DELETE" />
                        {hiddenFields}
                        <button type="submit" className={secondaryButtonClasses}>
                            Cancel
                        </button>
                    </form>
                    <form method="post" action="/oauth/authorize">
                        {hiddenFields}
                        <button type="submit" className={primaryButtonClasses}>
                            Allow
                        </button>
                    </form>
                </div>
            </section>
        </AppShell>
    );
}
