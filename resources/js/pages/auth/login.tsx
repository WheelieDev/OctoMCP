import { Form, Head, Link } from '@inertiajs/react';

import SiteFooter from '@/components/site-footer';

const inputClasses =
    'mt-1.5 block w-full rounded-lg border border-line bg-deep px-3.5 py-2.5 text-sm text-white placeholder:text-lavender/50 focus:border-pink focus:ring-2 focus:ring-pink/30 focus:outline-none';

export default function Login() {
    return (
        <>
            <Head title="Log in" />
            <main className="flex min-h-screen items-center justify-center bg-night bg-[radial-gradient(ellipse_at_top,_var(--color-deep),_var(--color-night)_70%)] px-4 text-white">
                <div className="w-full max-w-sm">
                    <Link href="/" className="mb-8 block text-center text-2xl font-semibold tracking-tight">
                        Octo<span className="text-pink">MCP</span>
                    </Link>

                    <div className="rounded-2xl border border-line bg-panel/80 p-8 shadow-2xl shadow-black/40">
                        <h1 className="mb-6 text-xl font-semibold">Log in</h1>

                        <Form action="/login" method="post" resetOnError={['password']} className="space-y-5">
                            {({ errors, processing }) => (
                                <>
                                    <div>
                                        <label htmlFor="email" className="block text-sm font-medium text-lavender">
                                            Email
                                        </label>
                                        <input
                                            id="email"
                                            type="email"
                                            name="email"
                                            required
                                            autoFocus
                                            autoComplete="email"
                                            placeholder="you@example.com"
                                            className={inputClasses}
                                        />
                                        {errors.email && <p className="mt-1.5 text-sm text-pink-light">{errors.email}</p>}
                                    </div>

                                    <div>
                                        <label htmlFor="password" className="block text-sm font-medium text-lavender">
                                            Password
                                        </label>
                                        <input
                                            id="password"
                                            type="password"
                                            name="password"
                                            required
                                            autoComplete="current-password"
                                            className={inputClasses}
                                        />
                                        {errors.password && (
                                            <p className="mt-1.5 text-sm text-pink-light">{errors.password}</p>
                                        )}
                                    </div>

                                    <label className="flex items-center gap-2 text-sm text-lavender">
                                        <input type="checkbox" name="remember" value="1" className="accent-pink" />
                                        Remember me
                                    </label>

                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="w-full rounded-lg bg-pink px-4 py-2.5 text-sm font-semibold text-night transition hover:bg-pink-light focus:ring-2 focus:ring-pink/40 focus:ring-offset-2 focus:ring-offset-panel focus:outline-none disabled:opacity-50"
                                    >
                                        {processing ? 'Logging in…' : 'Log in'}
                                    </button>
                                </>
                            )}
                        </Form>
                    </div>

                    <p className="mt-6 text-center text-sm text-lavender">
                        New here?{' '}
                        <Link href="/register" className="text-pink hover:text-pink-light">
                            Create an account
                        </Link>
                    </p>

                    <SiteFooter />
                </div>
            </main>
        </>
    );
}
