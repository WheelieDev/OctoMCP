import { Form, Link } from '@inertiajs/react';

import AuthLayout from '@/components/auth-layout';
import StatusMessage from '@/components/status-message';
import { errorClasses, inputClasses, labelClasses, submitButtonClasses } from '@/components/ui';

export default function Login() {
    return (
        <AuthLayout
            title="Log in"
            footer={
                <>
                    New here?{' '}
                    <Link href="/register" className="text-pink hover:text-pink-light">
                        Create an account
                    </Link>
                </>
            }
        >
            <StatusMessage />

            <Form action="/login" method="post" resetOnError={['password']} className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <div>
                            <label htmlFor="email" className={labelClasses}>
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
                            {errors.email && <p className={errorClasses}>{errors.email}</p>}
                        </div>

                        <div>
                            <div className="flex items-baseline justify-between">
                                <label htmlFor="password" className={labelClasses}>
                                    Password
                                </label>
                                <Link href="/forgot-password" className="text-xs text-pink hover:text-pink-light">
                                    Forgot password?
                                </Link>
                            </div>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autoComplete="current-password"
                                className={inputClasses}
                            />
                            {errors.password && <p className={errorClasses}>{errors.password}</p>}
                        </div>

                        <label className="flex items-center gap-2 text-sm text-lavender">
                            <input type="checkbox" name="remember" value="1" className="accent-pink" />
                            Remember me
                        </label>

                        <button type="submit" disabled={processing} className={submitButtonClasses}>
                            {processing ? 'Logging in…' : 'Log in'}
                        </button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
