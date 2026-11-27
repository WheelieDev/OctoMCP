import { labelClasses } from '@/components/ui';

const halfHours = Array.from({ length: 48 }, (_, i) => `${String(Math.floor(i / 2)).padStart(2, '0')}:${i % 2 ? '30' : '00'}`);

const selectClasses =
    'mt-1 block w-full rounded-lg border border-line bg-deep px-3 py-2 text-sm text-white focus:border-pink focus:ring-2 focus:ring-pink/30 focus:outline-none';

interface Props {
    id: string;
    start: string;
    end: string;
    onChange: (window: { start: string; end: string }) => void;
    error?: string;
}

/**
 * Economy 7 night hours, picked in GMT because meters keep them in GMT all year.
 */
export default function NightHours({ id, start, end, onChange, error }: Props) {
    return (
        <div>
            <div className="grid grid-cols-2 gap-3">
                <div>
                    <label htmlFor={`${id}-start`} className={labelClasses}>
                        Night rate starts
                    </label>
                    <select id={`${id}-start`} value={start} onChange={(e) => onChange({ start: e.target.value, end })} className={selectClasses}>
                        {halfHours.map((time) => (
                            <option key={time} value={time}>
                                {time} GMT
                            </option>
                        ))}
                    </select>
                </div>
                <div>
                    <label htmlFor={`${id}-end`} className={labelClasses}>
                        Night rate ends
                    </label>
                    <select id={`${id}-end`} value={end} onChange={(e) => onChange({ start, end: e.target.value })} className={selectClasses}>
                        {halfHours.map((time) => (
                            <option key={time} value={time}>
                                {time} GMT
                            </option>
                        ))}
                    </select>
                </div>
            </div>
            <p className="mt-1.5 text-xs text-lavender/70">
                Your bill or meter shows these. Meters keep them in GMT, so in summer they run an hour later on the clock.
            </p>
            {error && <p className="mt-1.5 text-sm text-pink-light">{error}</p>}
        </div>
    );
}
