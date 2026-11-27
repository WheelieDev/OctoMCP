import { useState } from 'react';

import { cardClasses, secondaryButtonClasses } from '@/components/ui';

interface Agent {
    name: string;
    steps: string[];
    snippet?: string;
}

const agentsFor = (mcpUrl: string): Agent[] => [
    {
        name: 'Claude',
        steps: [
            'In Claude (web or desktop), open Settings → Connectors.',
            'Choose "Add custom connector", name it Octo MCP and paste the server URL.',
            'Click Connect, log in here and allow access.',
            'In a chat, switch Octo MCP on from the tools menu and ask about your energy.',
        ],
    },
    {
        name: 'Claude Code',
        steps: [
            'Run the command below in your terminal.',
            'Then run /mcp inside Claude Code, pick octo-mcp and log in here to allow access.',
        ],
        snippet: `claude mcp add --transport http octo-mcp ${mcpUrl}`,
    },
    {
        name: 'ChatGPT',
        steps: [
            'In ChatGPT, open Settings → Apps & Connectors and turn on developer mode under Advanced.',
            'Create a new connector, name it Octo MCP, paste the server URL and choose OAuth.',
            'Log in here and allow access, then add Octo MCP to a chat.',
        ],
    },
    {
        name: 'Cursor',
        steps: ['Add this to ~/.cursor/mcp.json, then log in here when Cursor asks you to connect:'],
        snippet: JSON.stringify({ mcpServers: { 'octo-mcp': { url: mcpUrl } } }, null, 4),
    },
    {
        name: 'VS Code',
        steps: ['Add this to .vscode/mcp.json, then click Start above the server and log in here:'],
        snippet: JSON.stringify({ servers: { 'octo-mcp': { type: 'http', url: mcpUrl } } }, null, 4),
    },
];

function CopyButton({ text }: { text: string }) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        await navigator.clipboard.writeText(text);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    return (
        <button type="button" onClick={copy} className={`${secondaryButtonClasses} shrink-0`}>
            {copied ? 'Copied' : 'Copy'}
        </button>
    );
}

export default function AgentGuide({ mcpUrl }: { mcpUrl: string }) {
    const agents = agentsFor(mcpUrl);
    const [selected, setSelected] = useState(agents[0].name);
    const agent = agents.find((candidate) => candidate.name === selected) ?? agents[0];

    return (
        <section className={cardClasses}>
            <h2 className="text-xl font-semibold">Connect an AI assistant</h2>
            <p className="mt-1 text-sm text-lavender">
                Add Octo MCP to any assistant that supports MCP servers. You'll log in here to give it access, so
                there's no key to paste.
            </p>

            <label className="mt-5 block text-sm font-medium text-lavender">Server URL</label>
            <div className="mt-1.5 flex items-center gap-3">
                <code className="min-w-0 flex-1 truncate rounded-lg border border-line bg-deep px-3.5 py-2.5 text-sm">
                    {mcpUrl}
                </code>
                <CopyButton text={mcpUrl} />
            </div>

            <div role="tablist" className="mt-6 flex flex-wrap gap-2">
                {agents.map((candidate) => (
                    <button
                        key={candidate.name}
                        type="button"
                        role="tab"
                        aria-selected={candidate.name === agent.name}
                        onClick={() => setSelected(candidate.name)}
                        className={`rounded-full px-3.5 py-1.5 text-sm font-medium transition ${
                            candidate.name === agent.name
                                ? 'bg-pink text-night'
                                : 'border border-line text-lavender hover:border-pink hover:text-pink'
                        }`}
                    >
                        {candidate.name}
                    </button>
                ))}
            </div>

            <div role="tabpanel" className="mt-5 rounded-xl border border-line bg-deep/60 p-5 text-sm">
                <ol className="list-decimal space-y-2 pl-5 text-lavender marker:text-pink">
                    {agent.steps.map((step) => (
                        <li key={step}>{step}</li>
                    ))}
                </ol>

                {agent.snippet && (
                    <div className="mt-4 flex items-start gap-3">
                        <pre className="min-w-0 flex-1 overflow-x-auto rounded-lg border border-line bg-night p-3.5 text-xs text-white">
                            {agent.snippet}
                        </pre>
                        <CopyButton text={agent.snippet} />
                    </div>
                )}
            </div>
        </section>
    );
}
