import { Link } from '@inertiajs/react';

export default function SiteFooter() {
    return (
        <footer className="mt-16 space-y-4 text-center text-sm">
            <div
                role="note"
                className="flex items-start gap-3 rounded-xl border border-pink/40 bg-pink/10 px-4 py-3 text-left text-white"
            >
                <svg
                    aria-hidden="true"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                    className="mt-0.5 h-5 w-5 shrink-0 text-pink"
                >
                    <path
                        fillRule="evenodd"
                        d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.25v3.25a.75.75 0 0 0 1.5 0V9.75A.75.75 0 0 0 10 9H9Z"
                        clipRule="evenodd"
                    />
                </svg>
                <p>
                    <span className="font-semibold">Unofficial.</span> OctoMCP is an independent project. It is not
                    made by, affiliated with or endorsed by Octopus Energy.
                </p>
            </div>
            <Link href="/privacy" className="inline-block text-pink hover:text-pink-light">
                Privacy
            </Link>
        </footer>
    );
}
