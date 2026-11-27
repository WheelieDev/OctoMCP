import { Form, Head } from '@inertiajs/react';

import AppShell from '@/components/app-shell';
import { cardClasses, errorClasses, inputClasses, labelClasses, primaryButtonClasses } from '@/components/ui';
import WizardSteps from '@/components/wizard-steps';

const API_ACCESS_URL = 'https://octopus.energy/dashboard/new/accounts/personal-details/api-access';

const linkClasses = 'text-pink underline-offset-2 hover:text-pink-light hover:underline';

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
                    OctoMCP needs your Octopus account number and API key to read your meters, usage and bills.
                </p>

                <div className="mt-5 rounded-xl border border-line bg-deep/60 p-4 text-sm">
                    <h2 className="font-medium text-white">Where to find them</h2>
                    <ol className="mt-2 list-decimal space-y-1.5 pl-5 text-lavender">
                        <li>
                            Sign in to Octopus and open the{' '}
                            <a href={API_ACCESS_URL} target="_blank" rel="noreferrer" className={linkClasses}>
                                API access page
                            </a>
                            . You can also get there from Personal details, then API access.
                        </li>
                        <li>
                            Your account number is shown near the top of the page. It looks like{' '}
                            <span className="font-mono text-white">A-1234ABCD</span>.
                        </li>
                        <li>
                            Copy your API key, which starts with <span className="font-mono text-white">sk_live_</span>.
                            If you don&rsquo;t have one yet, generate it there first.
                        </li>
                        <li>Paste both below. We check them with Octopus before saving anything.</li>
                    </ol>
                    <p className="mt-3 text-xs text-lavender/80">
                        Your key is stored encrypted. Keep it private: anyone with it can see your Octopus account. You
                        can stop OctoMCP using it at any time by generating a new key on the same page.
                    </p>
                </div>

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
                                <div className="flex items-baseline justify-between">
                                    <label htmlFor="octopus_api_key" className={labelClasses}>
                                        API key
                                    </label>
                                    <a href={API_ACCESS_URL} target="_blank" rel="noreferrer" className={`text-xs ${linkClasses}`}>
                                        Get your API key
                                    </a>
                                </div>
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
