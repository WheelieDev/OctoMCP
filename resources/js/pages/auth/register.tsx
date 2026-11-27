import { Form, Head, Link } from '@inertiajs/react';

import SiteFooter from '@/components/site-footer';
import { cardClasses, errorClasses, inputClasses, labelClasses } from '@/components/ui';

const fields = [
    { name: 'name', label: 'Name', type: 'text', autoComplete: 'name' },
    { name: 'email', label: 'Email', type: 'email', autoComplete: 'email' },
    { name: 'password', label: 'Password', type: 'password', autoComplete: 'new-password' },
    { name: 'password_confirmation', label: 'Confirm password', type: 'password', autoComplete: 'new-password' },
] as const;

export default function Register() {
    return (
        <>
            <Head title="Create an account" />
            <main className="flex min-h-screen items-center justify-center bg-night bg-[radial-gradient(ellipse_at_top,_var(--color-deep),_var(--color-night)_70%)] px-4 py-10 text-white">
                <div className="w-full max-w-sm">
                    <Link href="/" className="mb-8 block text-center text-2xl font-semibold tracking-tight">
                        Octo<span className="text-pink">MCP</span>
                    </Link>

                    <div className={cardClasses}>
                        <h1 className="mb-6 text-xl font-semibold">Create an account</h1>

                        <Form
                            action="/register"
                            method="post"
                            resetOnError={['password', 'password_confirmation']}
                            className="space-y-5"
                        >
                            {({ errors, processing }) => (
                                <>
                                    {fields.map((field, index) => (
                                        <div key={field.name}>
                                            <label htmlFor={field.name} className={labelClasses}>
                                                {field.label}
                                            </label>
                                            <input
                                                id={field.name}
                                                type={field.type}
                                                name={field.name}
                                                required
                                                autoFocus={index === 0}
                                                autoComplete={field.autoComplete}
                                                className={inputClasses}
                                            />
                                            {errors[field.name] && <p className={errorClasses}>{errors[field.name]}</p>}
                                        </div>
                                    ))}

                                    <p className="text-xs text-lavender">
                                        By creating an account you agree to how we handle your data in our{' '}
                                        <Link href="/privacy" className="text-pink hover:text-pink-light">
                                            privacy policy
                                        </Link>
                                        .
                                    </p>

                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="w-full rounded-lg bg-pink px-4 py-2.5 text-sm font-semibold text-night transition hover:bg-pink-light focus:ring-2 focus:ring-pink/40 focus:ring-offset-2 focus:ring-offset-panel focus:outline-none disabled:opacity-50"
                                    >
                                        {processing ? 'Creating account…' : 'Create account'}
                                    </button>
                                </>
                            )}
                        </Form>
                    </div>

                    <p className="mt-6 text-center text-sm text-lavender">
                        Already have an account?{' '}
                        <Link href="/login" className="text-pink hover:text-pink-light">
                            Log in
                        </Link>
                    </p>

                    <SiteFooter />
                </div>
            </main>
        </>
    );
}
