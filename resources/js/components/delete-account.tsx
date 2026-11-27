import { Form } from '@inertiajs/react';
import { useState } from 'react';

import { cardClasses, errorClasses, inputClasses, labelClasses, secondaryButtonClasses } from '@/components/ui';

export default function DeleteAccount() {
    const [isConfirming, setIsConfirming] = useState(false);

    return (
        <section className={cardClasses}>
            <h2 className="text-xl font-semibold">Delete account</h2>
            <p className="mt-1 text-sm text-lavender">
                Removes your Octopus details, meters and every AI assistant's access straight away. This can't be undone.
            </p>

            {isConfirming ? (
                <Form action="/account" method="delete" resetOnError={['password']} className="mt-5 space-y-4">
                    {({ errors, processing }) => (
                        <>
                            <div>
                                <label htmlFor="delete-password" className={labelClasses}>
                                    Enter your password to confirm
                                </label>
                                <input
                                    id="delete-password"
                                    type="password"
                                    name="password"
                                    required
                                    autoFocus
                                    autoComplete="current-password"
                                    className={inputClasses}
                                />
                                {errors.password && <p className={errorClasses}>{errors.password}</p>}
                            </div>
                            <div className="flex gap-3">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="rounded-lg bg-pink-light px-4 py-2.5 text-sm font-semibold text-night transition hover:bg-pink disabled:opacity-50"
                                >
                                    {processing ? 'Deleting…' : 'Delete my account'}
                                </button>
                                <button type="button" onClick={() => setIsConfirming(false)} className={secondaryButtonClasses}>
                                    Cancel
                                </button>
                            </div>
                        </>
                    )}
                </Form>
            ) : (
                <button type="button" onClick={() => setIsConfirming(true)} className={`${secondaryButtonClasses} mt-5`}>
                    Delete account
                </button>
            )}
        </section>
    );
}
