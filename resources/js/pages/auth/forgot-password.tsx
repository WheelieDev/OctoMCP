import { Form, Link } from '@inertiajs/react';

import AuthLayout from '@/components/auth-layout';
import StatusMessage from '@/components/status-message';
import { errorClasses, inputClasses, labelClasses, submitButtonClasses } from '@/components/ui';

export default function ForgotPassword() {
    return (
        <AuthLayout
            title="Reset your password"
            footer={
                <>
                    Remembered it?{' '}
                    <Link href="/login" className="text-pink hover:text-pink-light">
                        Log in
                    </Link>
                </>
            }
        >
            <StatusMessage />

            <p className="mb-5 text-sm text-lavender">
                Enter the email you signed up with and we&rsquo;ll send you a link to choose a new password.
            </p>

            <Form action="/forgot-password" method="post" className="space-y-5">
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

                        <button type="submit" disabled={processing} className={submitButtonClasses}>
                            {processing ? 'Sending…' : 'Email me a reset link'}
                        </button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
