import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import AppShell from '@/components/app-shell';
import { cardClasses, errorClasses, primaryButtonClasses, secondaryButtonClasses } from '@/components/ui';
import WizardSteps from '@/components/wizard-steps';

interface OctopusMeter {
    key: string;
    fuel: 'electricity' | 'gas';
    point_number: string;
    serial_number: string;
    is_export: boolean;
    latest_reading_at: string | null;
    is_two_rate: boolean;
}

interface Props {
    meters: OctopusMeter[];
    selected: string[];
    unavailable: string | null;
}

const describe = (meter: OctopusMeter) => {
    if (meter.fuel === 'gas') {
        return 'Gas';
    }

    if (meter.is_export) {
        return 'Electricity export';
    }

    return meter.is_two_rate ? 'Electricity, Economy 7' : 'Electricity';
};

const latestReading = (meter: OctopusMeter) =>
    meter.latest_reading_at
        ? `Last reading ${new Date(meter.latest_reading_at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })}`
        : 'No smart readings yet';

export default function Meters({ meters, selected, unavailable }: Props) {
    const form = useForm({ meters: selected });

    const toggle = (key: string) => {
        form.setData(
            'meters',
            form.data.meters.includes(key) ? form.data.meters.filter((k) => k !== key) : [...form.data.meters, key],
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/setup/meters');
    };

    return (
        <AppShell>
            <Head title="Choose meters" />
            <WizardSteps current={2} />

            <section className={cardClasses}>
                <h1 className="text-xl font-semibold">Choose your meters</h1>
                <p className="mt-1 text-sm text-lavender">These are the meters Octopus has for your current home.</p>

                {unavailable ? (
                    <div className="mt-6 space-y-4">
                        <p className={errorClasses}>{unavailable}</p>
                        <button type="button" onClick={() => router.reload()} className={secondaryButtonClasses}>
                            Try again
                        </button>
                    </div>
                ) : meters.length === 0 ? (
                    <p className="mt-6 rounded-lg border border-dashed border-line px-4 py-6 text-center text-sm text-lavender">
                        Octopus has no meters on this account for your current home.
                    </p>
                ) : (
                    <form onSubmit={submit} className="mt-6 space-y-3">
                        {meters.map((meter) => (
                            <label
                                key={meter.key}
                                className="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-deep/60 p-4 transition has-[:checked]:border-pink"
                            >
                                <input
                                    type="checkbox"
                                    checked={form.data.meters.includes(meter.key)}
                                    onChange={() => toggle(meter.key)}
                                    className="mt-1 accent-pink"
                                />
                                <span className="text-sm">
                                    <span className="block font-medium text-white">{describe(meter)}</span>
                                    <span className="block text-lavender">
                                        {meter.fuel === 'gas' ? 'MPRN' : 'MPAN'} {meter.point_number} · Serial{' '}
                                        {meter.serial_number}
                                    </span>
                                    <span className="block text-xs text-lavender/70">{latestReading(meter)}</span>
                                </span>
                            </label>
                        ))}

                        {form.errors.meters && <p className={errorClasses}>{form.errors.meters}</p>}

                        <div className="flex items-center justify-between pt-3">
                            <Link href="/setup/connect" className="text-sm text-lavender hover:text-pink">
                                ← Back
                            </Link>
                            <button
                                type="submit"
                                disabled={form.processing || form.data.meters.length === 0}
                                className={primaryButtonClasses}
                            >
                                {form.processing ? 'Saving…' : 'Finish'}
                            </button>
                        </div>
                    </form>
                )}
            </section>
        </AppShell>
    );
}
