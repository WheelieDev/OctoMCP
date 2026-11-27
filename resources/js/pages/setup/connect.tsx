import { Form, Head } from '@inertiajs/react';

import AppShell from '@/components/app-shell';
import { cardClasses, errorClasses, inputClasses, labelClasses, primaryButtonClasses } from '@/components/ui';
import WizardSteps from '@/components/wizard-steps';

interface Props {
    hasApiKey: boolean;
    accountNumber: string | null;
}

export default function Connect({ hasApiKey, accountNumber }: Props) {
    return (
        <AppShell>
            <Head title="Connect Octopus" />
            <WizardSteps current={1} />

            <section className={cardClasses}>
                <h1 className="text-xl font-semibold">Connect your Octopus account</h1>
                <p className="mt-1 text-sm text-lavender">
                    Both are in your Octopus account: the account number is at the top of your dashboard, and the API
                    key is under Personal details, then API access. We check them with Octopus before saving.
                </p>

                <Form action="/setup/connect" method="post" resetOnError={['octopus_api_key']} className="mt-6 space-y-5">
                    {({ errors, processing }) => (
                        <>
                            <div>
                                <label htmlFor="octopus_account_number" className={labelClasses}>
                                    Account number
                                </label>
                                <input
                                    id="octopus_account_number"
                                    name="octopus_account_number"
                                    required
                                    autoFocus
                                    autoComplete="off"
                                    defaultValue={accountNumber ?? ''}
                                    placeholder="A-1234ABCD"
                                    className={`${inputClasses} uppercase`}
                                />
                                {errors.octopus_account_number && (
                                    <p className={errorClasses}>{errors.octopus_account_number}</p>
                                )}
                            </div>

                            <div>
                                <label htmlFor="octopus_api_key" className={labelClasses}>
                                    API key
                                </label>
                                <input
                                    id="octopus_api_key"
                                    name="octopus_api_key"
                                    type="password"
                                    required={!hasApiKey}
                                    autoComplete="off"
                                    placeholder={hasApiKey ? 'Saved. Enter a new key to replace it' : 'sk_live_…'}
                                    className={inputClasses}
                                />
                                {errors.octopus_api_key && <p className={errorClasses}>{errors.octopus_api_key}</p>}
                                {hasApiKey && !errors.octopus_api_key && (
                                    <p className="mt-1.5 text-sm text-lavender">
                                        <span className="text-pink">●</span> A key is saved. Leave this blank to keep it.
                                    </p>
                                )}
                            </div>

                            <div className="flex justify-end">
                                <button type="submit" disabled={processing} className={primaryButtonClasses}>
                                    {processing ? 'Checking with Octopus…' : 'Continue'}
                                </button>
                            </div>
                        </>
                    )}
                </Form>
            </section>
        </AppShell>
    );
}
