import { usePage } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { cn } from '@/lib/utils';

type PageTutorial = {
    id: number;
    name: string;
    url: string;
};

export default function TutorialLink({ className }: { className?: string }) {
    const { pageTutorial } = usePage<{
        pageTutorial: PageTutorial | null;
    }>().props;

    if (!pageTutorial) {
        return null;
    }

    return (
        <a
            href={pageTutorial.url}
            target="_blank"
            rel="noopener noreferrer"
            className={cn(
                'inline-flex shrink-0 items-center gap-1 text-xs font-medium text-indigo-600 transition-colors hover:text-indigo-800 hover:underline dark:text-indigo-400 dark:hover:text-indigo-300',
                className,
            )}
            title={`Open ${pageTutorial.name} tutorial in a new tab`}
        >
            Tutorial
            <ExternalLink className="size-3" />
        </a>
    );
}
