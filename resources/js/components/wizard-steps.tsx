const steps = ['Connect Octopus', 'Choose meters'];

export default function WizardSteps({ current }: { current: number }) {
    return (
        <ol className="mb-6 flex items-center gap-3 text-sm">
            {steps.map((label, index) => {
                const step = index + 1;
                const isDone = step < current;
                const isCurrent = step === current;

                return (
                    <li key={label} className="flex items-center gap-3">
                        {index > 0 && <span className={`h-px w-8 ${isDone || isCurrent ? 'bg-pink' : 'bg-line'}`} />}
                        <span
                            aria-current={isCurrent ? 'step' : undefined}
                            className={`flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold ${
                                isCurrent
                                    ? 'bg-pink text-night'
                                    : isDone
                                      ? 'border border-pink text-pink'
                                      : 'border border-line text-lavender'
                            }`}
                        >
                            {isDone ? '✓' : step}
                        </span>
                        <span className={isCurrent ? 'font-medium text-white' : 'text-lavender'}>{label}</span>
                    </li>
                );
            })}
        </ol>
    );
}
