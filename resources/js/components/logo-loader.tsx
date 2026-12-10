import { cn } from '@/lib/utils';

export default function LogoLoader({ className, size = 48 }: { className?: string; size?: number }) {
    return (
        <div 
            className={cn("relative flex items-center justify-center", className)}
            style={{ width: size, height: size }}
        >
            <svg
                viewBox="0 0 100 100"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                className="absolute inset-0 size-full -rotate-90"
            >
                <defs>
                    <linearGradient id="dhanode-gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stopColor="#4f46e5" /> {/* Indigo-600 */}
                        <stop offset="50%" stopColor="#2563eb" /> {/* Blue-600 */}
                        <stop offset="100%" stopColor="#06b6d4" /> {/* Cyan-500 */}
                    </linearGradient>
                    <filter id="glow">
                        <feGaussianBlur stdDeviation="4" result="coloredBlur"/>
                        <feMerge>
                            <feMergeNode in="coloredBlur"/>
                            <feMergeNode in="SourceGraphic"/>
                        </feMerge>
                    </filter>
                </defs>

                {/* Subtle background track */}
                <path
                    d="M 30 80 L 30 20 C 85 20, 85 80, 30 80 Z"
                    stroke="currentColor"
                    strokeWidth="8"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    className="text-slate-200/50"
                />

                {/* Animated foreground path */}
                <path
                    d="M 30 80 L 30 20 C 85 20, 85 80, 30 80 Z"
                    stroke="url(#dhanode-gradient)"
                    strokeWidth="8"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeDasharray="210"
                    strokeDashoffset="210"
                    filter="url(#glow)"
                    className="origin-center animate-[draw-d_2s_ease-in-out_infinite]"
                />

                {/* The arrow head that appears to be tracing */}
                <path
                    d="M 22 72 L 30 80 L 38 72"
                    stroke="url(#dhanode-gradient)"
                    strokeWidth="8"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    className="origin-center animate-[pulse-arrow_2s_ease-in-out_infinite]"
                />
            </svg>

            {/* Add global styles for these specific animations */}
            <style dangerouslySetInnerHTML={{__html: `
                @keyframes draw-d {
                    0% { stroke-dashoffset: 210; }
                    50% { stroke-dashoffset: 0; }
                    100% { stroke-dashoffset: -210; }
                }
                @keyframes pulse-arrow {
                    0% { opacity: 0; transform: scale(0.8); }
                    40% { opacity: 1; transform: scale(1); }
                    60% { opacity: 1; transform: scale(1); }
                    100% { opacity: 0; transform: scale(0.8); }
                }
            `}} />
        </div>
    );
}
