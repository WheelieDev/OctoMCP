import { Head, Link, usePage } from '@inertiajs/react';

import AgentGuide from '@/components/agent-guide';
import AppShell from '@/components/app-shell';
import DeleteAccount from '@/components/delete-account';
import SupportProject from '@/components/support-project';
import { cardClasses, secondaryButtonClasses } from '@/components/ui';

interface Meter {
    fuel: 'electricity' | 'gas';
    point_number: string;
    serial_number: string;
    is_export: boolean;
}

interface Props {
    accountNumber: string;
    mcpUrl: string;
    meters: Meter[];
}

const describe = (meter: Meter) => {
    if (meter.fuel === 'gas') {
        return 'Gas';
    }

    return meter.is_export ? 'Electricity export' : 'Electricity';
};

export default function Settings({ accountNumber, mcpUrl, meters }: Props) {
    const success = usePage().flash?.success as string | undefined;

    return (
        <AppShell>
            <Head title="Settings" />

            {success && (
                <p className="mb-6 rounded-lg border border-pink/40 bg-pink/10 px-4 py-3 text-sm text-pink-light">
                    {success}
                </p>
            )}

            <div className="space-y-6">
                <AgentGuide mcpUrl={mcpUrl} />

                <section className={cardClasses}>
                    <div className="flex items-start justify-between gap-4">
                        <div>
                            <h1 className="text-xl font-semibold">Octopus account</h1>
                            <p className="mt-1 text-sm text-lavender">
                                Account <span className="font-medium text-white">{accountNumber}</span>, with your API key
                                saved.
                            </p>
                        </div>
                        <Link href="/setup/connect" className={secondaryButtonClasses}>
                            Change
                        </Link>
                    </div>
                </section>

                <section className={cardClasses}>
                    <div className="flex items-start justify-between gap-4">
                        <div>
                            <h2 className="text-xl font-semibold">Meters</h2>
                            <p className="mt-1 text-sm text-lavender">Imported from your Octopus account.</p>
                        </div>
                        <Link href="/setup/meters" className={secondaryButtonClasses}>
                            Re-import
                        </Link>
                    </div>

                    <ul className="mt-5 space-y-3">
                        {meters.map((meter) => (
                            <li
                                key={`${meter.fuel}:${meter.point_number}:${meter.serial_number}`}
                                className="rounded-xl border border-line bg-deep/60 p-4 text-sm"
                            >
                                <span className="block font-medium">{describe(meter)}</span>
                                <span className="block text-lavender">
                                    {meter.fuel === 'gas' ? 'MPRN' : 'MPAN'} {meter.point_number} · Serial{' '}
                                    {meter.serial_number}
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>

                <SupportProject />

                <DeleteAccount />
            </div>
        </AppShell>
    );
}
