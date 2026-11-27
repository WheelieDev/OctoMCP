import { Form, Link } from '@inertiajs/react';

import AuthLayout from '@/components/auth-layout';
import { errorClasses, inputClasses, labelClasses, submitButtonClasses } from '@/components/ui';

const fields = [
    { name: 'name', label: 'Name', type: 'text', autoComplete: 'name' },
    { name: 'email', label: 'Email', type: 'email', autoComplete: 'email' },
    { name: 'password', label: 'Password', type: 'password', autoComplete: 'new-password' },
    { name: 'password_confirmation', label: 'Confirm password', type: 'password', autoComplete: 'new-password' },
] as const;

export default function Register() {
    return (
        <AuthLayout
            title="Create an account"
            footer={
                <>
                    Already have an account?{' '}
                    <Link href="/login" className="text-pink hover:text-pink-light">
                        Log in
                    </Link>
                </>
            }
        >
            <Form action="/register" method="post" resetOnError={['password', 'password_confirmation']} className="space-y-5">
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

                        <button type="submit" disabled={processing} className={submitButtonClasses}>
                            {processing ? 'Creating account…' : 'Create account'}
                        </button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
