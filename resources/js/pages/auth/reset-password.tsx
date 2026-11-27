import { Form, Link } from '@inertiajs/react';

import AuthLayout from '@/components/auth-layout';
import { errorClasses, inputClasses, labelClasses, submitButtonClasses } from '@/components/ui';

interface Props {
    token: string;
    email: string;
}

export default function ResetPassword({ token, email }: Props) {
    return (
        <AuthLayout
            title="Choose a new password"
            footer={
                <>
                    Link expired?{' '}
                    <Link href="/forgot-password" className="text-pink hover:text-pink-light">
                        Send a new one
                    </Link>
                </>
            }
        >
            <Form
                action="/reset-password"
                method="post"
                resetOnError={['password', 'password_confirmation']}
                className="space-y-5"
            >
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="token" value={token} />

                        <div>
                            <label htmlFor="email" className={labelClasses}>
                                Email
                            </label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autoComplete="email"
                                defaultValue={email}
                                className={inputClasses}
                            />
                            {errors.email && <p className={errorClasses}>{errors.email}</p>}
                        </div>

                        <div>
                            <label htmlFor="password" className={labelClasses}>
                                New password
                            </label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autoFocus
                                autoComplete="new-password"
                                className={inputClasses}
                            />
                            {errors.password && <p className={errorClasses}>{errors.password}</p>}
                        </div>

                        <div>
                            <label htmlFor="password_confirmation" className={labelClasses}>
                                Confirm new password
                            </label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                autoComplete="new-password"
                                className={inputClasses}
                            />
                        </div>

                        <button type="submit" disabled={processing} className={submitButtonClasses}>
                            {processing ? 'Saving…' : 'Reset password'}
                        </button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
