import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import AppShell from '@/components/app-shell';
import NightHours from '@/components/night-hours';
import { cardClasses, primaryButtonClasses, secondaryButtonClasses } from '@/components/ui';

interface Meter {
    id: number;
    fuel: 'electricity' | 'gas';
    point_number: string;
    serial_number: string;
    is_export: boolean;
    night_window: { start: string; end: string; is_default: boolean } | null;
}

interface Props {
    accountNumber: string;
    meters: Meter[];
}

const describe = (meter: Meter) => {
    if (meter.fuel === 'gas') {
        return 'Gas';
    }

    return meter.is_export ? 'Electricity export' : 'Electricity';
};

function MeterNightHours({ meter }: { meter: Meter & { night_window: NonNullable<Meter['night_window']> } }) {
    const [isEditing, setEditing] = useState(false);
    const form = useForm({ start: meter.night_window.start, end: meter.night_window.end });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(`/settings/meters/${meter.id}/night-window`, {
            preserveScroll: true,
            onSuccess: () => setEditing(false),
        });
    };

    if (!isEditing) {
        return (
            <div className="mt-3 flex items-center justify-between gap-3 border-t border-line pt-3 text-xs text-lavender">
                <span>
                    Economy 7 night hours: {meter.night_window.start} to {meter.night_window.end} GMT
                    {meter.night_window.is_default && ' (the usual default, not set by you)'}. Only used on a day and night
                    tariff.
                </span>
                <button type="button" onClick={() => setEditing(true)} className="shrink-0 text-pink hover:text-pink-light">
                    Change
                </button>
            </div>
        );
    }

    return (
        <form onSubmit={submit} className="mt-3 space-y-3 border-t border-line pt-3">
            <NightHours
                id={`night-${meter.id}`}
                start={form.data.start}
                end={form.data.end}
                onChange={(window) => form.setData(window)}
                error={form.errors.start ?? form.errors.end}
            />
            <div className="flex justify-end gap-3">
                <button type="button" onClick={() => setEditing(false)} className="text-sm text-lavender hover:text-pink">
                    Cancel
                </button>
                <button type="submit" disabled={form.processing} className={`${primaryButtonClasses} px-4 py-2`}>
                    {form.processing ? 'Saving…' : 'Save night hours'}
                </button>
            </div>
        </form>
    );
}

export default function Settings({ accountNumber, meters }: Props) {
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
                                {meter.night_window && <MeterNightHours meter={{ ...meter, night_window: meter.night_window }} />}
                            </li>
                        ))}
                    </ul>
                </section>
            </div>
        </AppShell>
    );
}
