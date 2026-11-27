import { Link } from '@inertiajs/react';

export default function Logo({ className = '' }: { className?: string }) {
    return (
        <Link href="/" className={`text-2xl font-semibold tracking-tight ${className}`}>
            Octo<span className="text-pink">MCP</span>
        </Link>
    );
}
