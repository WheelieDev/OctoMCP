import { usePage } from '@inertiajs/react';

/**
 * A one-off "status" flash message, such as "We have sent you a link".
 */
export default function StatusMessage() {
    const status = usePage().flash?.status as string | undefined;

    if (!status) {
        return null;
    }

    return (
        <p role="status" className="mb-5 rounded-lg border border-pink/40 bg-pink/10 px-3.5 py-2.5 text-sm text-white">
            {status}
        </p>
    );
}
