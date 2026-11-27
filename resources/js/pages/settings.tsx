import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

import type { SharedProps } from '@/types';

type Fuel = 'electricity' | 'gas';

interface MeterFields {
    fuel: Fuel;
    point_number: string;
    serial_number: string;
}

interface Props {
    hasApiKey: boolean;
    meters: MeterFields[];
}

const inputClasses =
    'mt-1.5 block w-full rounded-lg border border-line bg-deep px-3.5 py-2.5 text-sm text-white placeholder:text-lavender/50 focus:border-pink focus:ring-2 focus:ring-pink/30 focus:outline-none';
const labelClasses = 'block text-sm font-medium text-lavender';
const errorClasses = 'mt-1.5 text-sm text-pink-light';

const pointNumberLabel = (fuel: Fuel) => (fuel === 'electricity' ? 'MPAN' : 'MPRN');

export default function Settings({ hasApiKey, meters }: Props) {
    const page = usePage<SharedProps>();
    const { auth } = page.props;
    const success = page.flash?.success as string | undefined;

    const form = useForm({
        octopus_api_key: '',
        meters,
    });

    const errors = form.errors as Record<string, string | undefined>;

    const updateMeter = (index: number, fields: Partial<MeterFields>) => {
        form.setData(
            'meters',
            form.data.meters.map((meter, i) => (i === index ? { ...meter, ...fields } : meter)),
        );
    };

    const addMeter = () => {
        form.setData('meters', [...form.data.meters, { fuel: 'electricity', point_number: '', serial_number: '' }]);
    };

    const removeMeter = (index: number) => {
        form.setData(
            'meters',
            form.data.meters.filter((_, i) => i !== index),
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put('/settings', {
            preserveScroll: true,
            onSuccess: () => form.reset('octopus_api_key'),
        });
    };

    return (
        <>
            <Head title="Settings" />
            <div className="min-h-screen bg-night bg-[radial-gradient(ellipse_at_top,_var(--color-deep),_var(--color-night)_70%)] px-4 py-10 text-white">
                <div className="mx-auto max-w-2xl">
                    <header className="mb-8 flex items-center justify-between">
                        <p className="text-2xl font-semibold tracking-tight">
                            Energy<span className="text-pink">MCP</span>
                        </p>
                        <div className="flex items-center gap-4 text-sm text-lavender">
                            <span>{auth.user?.email}</span>
                            <Link href="/logout" method="post" as="button" className="text-pink hover:text-pink-light">
                                Log out
                            </Link>
                        </div>
                    </header>

                    <form onSubmit={submit} className="space-y-6">
                        <section className="rounded-2xl border border-line bg-panel/80 p-8 shadow-2xl shadow-black/40">
                            <h1 className="text-xl font-semibold">Octopus API key</h1>
                            <p className="mt-1 text-sm text-lavender">
                                Find it in your Octopus account under Personal details, then API access.
                            </p>

                            <div className="mt-5">
                                <label htmlFor="octopus_api_key" className={labelClasses}>
                                    API key
                                </label>
                                <input
                                    id="octopus_api_key"
                                    type="password"
                                    autoComplete="off"
                                    value={form.data.octopus_api_key}
                                    onChange={(e) => form.setData('octopus_api_key', e.target.value)}
                                    placeholder={hasApiKey ? 'Saved. Enter a new key to replace it' : 'sk_live_…'}
                                    className={inputClasses}
                                />
                                {errors.octopus_api_key && <p className={errorClasses}>{errors.octopus_api_key}</p>}
                                {hasApiKey && (
                                    <p className="mt-1.5 text-sm text-lavender">
                                        <span className="text-pink">●</span> A key is saved. Leave this blank to keep it.
                                    </p>
                                )}
                            </div>
                        </section>

                        <section className="rounded-2xl border border-line bg-panel/80 p-8 shadow-2xl shadow-black/40">
                            <h2 className="text-xl font-semibold">Meters</h2>
                            <p className="mt-1 text-sm text-lavender">
                                The meter point number and serial number are on your bill or in your Octopus account.
                            </p>

                            <div className="mt-5 space-y-4">
                                {form.data.meters.length === 0 && (
                                    <p className="rounded-lg border border-dashed border-line px-4 py-6 text-center text-sm text-lavender">
                                        No meters yet.
                                    </p>
                                )}

                                {form.data.meters.map((meter, index) => (
                                    <div key={index} className="rounded-xl border border-line bg-deep/60 p-4">
                                        <div className="grid gap-4 sm:grid-cols-[8rem_1fr_1fr]">
                                            <div>
                                                <label htmlFor={`fuel-${index}`} className={labelClasses}>
                                                    Fuel
                                                </label>
                                                <select
                                                    id={`fuel-${index}`}
                                                    value={meter.fuel}
                                                    onChange={(e) => updateMeter(index, { fuel: e.target.value as Fuel })}
                                                    className={inputClasses}
                                                >
                                                    <option value="electricity">Electricity</option>
                                                    <option value="gas">Gas</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label htmlFor={`point-${index}`} className={labelClasses}>
                                                    {pointNumberLabel(meter.fuel)}
                                                </label>
                                                <input
                                                    id={`point-${index}`}
                                                    inputMode="numeric"
                                                    value={meter.point_number}
                                                    onChange={(e) => updateMeter(index, { point_number: e.target.value.trim() })}
                                                    className={inputClasses}
                                                />
                                                {errors[`meters.${index}.point_number`] && (
                                                    <p className={errorClasses}>{errors[`meters.${index}.point_number`]}</p>
                                                )}
                                            </div>
                                            <div>
                                                <label htmlFor={`serial-${index}`} className={labelClasses}>
                                                    Serial number
                                                </label>
                                                <input
                                                    id={`serial-${index}`}
                                                    value={meter.serial_number}
                                                    onChange={(e) => updateMeter(index, { serial_number: e.target.value.trim() })}
                                                    className={inputClasses}
                                                />
                                                {errors[`meters.${index}.serial_number`] && (
                                                    <p className={errorClasses}>{errors[`meters.${index}.serial_number`]}</p>
                                                )}
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => removeMeter(index)}
                                            className="mt-3 text-sm text-lavender hover:text-pink-light"
                                        >
                                            Remove meter
                                        </button>
                                    </div>
                                ))}

                                {errors.meters && <p className={errorClasses}>{errors.meters}</p>}

                                <button
                                    type="button"
                                    onClick={addMeter}
                                    className="w-full rounded-lg border border-dashed border-line px-4 py-2.5 text-sm font-medium text-lavender transition hover:border-pink hover:text-pink"
                                >
                                    + Add a meter
                                </button>
                            </div>
                        </section>

                        <div className="flex items-center justify-end gap-4">
                            {success && !form.isDirty && <p className="text-sm text-lavender">{success}</p>}
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="rounded-lg bg-pink px-6 py-2.5 text-sm font-semibold text-night transition hover:bg-pink-light focus:ring-2 focus:ring-pink/40 focus:ring-offset-2 focus:ring-offset-night focus:outline-none disabled:opacity-50"
                            >
                                {form.processing ? 'Saving…' : 'Save settings'}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </>
    );
}
