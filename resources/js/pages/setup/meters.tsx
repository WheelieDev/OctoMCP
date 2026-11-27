import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import AppShell from '@/components/app-shell';
import NightHours from '@/components/night-hours';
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

type NightWindows = Record<string, { start: string; end: string }>;

interface Props {
    meters: OctopusMeter[];
    selected: string[];
    nightWindows?: NightWindows;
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

export default function Meters({ meters, selected, nightWindows = {}, unavailable }: Props) {
    const form = useForm({ meters: selected, night_windows: nightWindows });
    const errors = form.errors as Record<string, string | undefined>;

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
                        {meters.map((meter) => {
                            const isChosen = form.data.meters.includes(meter.key);
                            const nightWindow = form.data.night_windows[meter.key];

                            return (
                                <div
                                    key={meter.key}
                                    className={`rounded-xl border bg-deep/60 p-4 transition ${isChosen ? 'border-pink' : 'border-line'}`}
                                >
                                    <label className="flex cursor-pointer items-start gap-3">
                                        <input
                                            type="checkbox"
                                            checked={isChosen}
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

                                    {meter.is_two_rate && isChosen && nightWindow && (
                                        <div className="mt-4 border-t border-line pt-4 pl-7">
                                            <NightHours
                                                id={`night-${meter.key}`}
                                                start={nightWindow.start}
                                                end={nightWindow.end}
                                                onChange={(window) => form.setData('night_windows', { ...form.data.night_windows, [meter.key]: window })}
                                                error={errors[`night_windows.${meter.key}.start`] ?? errors[`night_windows.${meter.key}.end`]}
                                            />
                                        </div>
                                    )}
                                </div>
                            );
                        })}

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
