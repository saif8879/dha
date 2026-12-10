import { Head } from '@inertiajs/react';
import { Eye, LoaderCircle } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { apiFetch } from '@/lib/api';
import { publishNavigationPreferences } from '@/lib/navigation-preferences';

type HiddenItem = {
    id: number;
    item_key: string;
    label: string;
    web_href: string;
    hidden_at: string | null;
};

export default function UnhidePage({
    hiddenItems: initialItems,
}: {
    hiddenItems: HiddenItem[];
}) {
    const [hiddenItems, setHiddenItems] = useState(initialItems);
    const [restoring, setRestoring] = useState<string | null>(null);

    async function restore(item: HiddenItem) {
        setRestoring(item.item_key);

        try {
            const response = await apiFetch<{
                hidden_items: HiddenItem[];
            }>('/api/navigation-preferences/unhide', {
                method: 'PUT',
                body: JSON.stringify({ item_key: item.item_key }),
            });
            setHiddenItems(response.hidden_items);
            publishNavigationPreferences(
                response.hidden_items.map((hidden) => hidden.item_key),
            );
            toast.success(`${item.label} restored to your menus.`);
        } catch (error) {
            toast.error(
                error instanceof Error
                    ? error.message
                    : 'Unable to restore page.',
            );
        } finally {
            setRestoring(null);
        }
    }

    return (
        <>
            <Head title="Unhide Page" />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Unhide Page"
                    description="Restore pages, reports, and features that you have hidden from your menus."
                />

                {hiddenItems.length === 0 ? (
                    <Card>
                        <CardContent className="flex min-h-40 flex-col items-center justify-center text-center">
                            <Eye className="mb-3 h-8 w-8 text-muted-foreground" />
                            <p className="font-medium">No hidden pages</p>
                            <p className="text-sm text-muted-foreground">
                                Long-press a menu item to hide it. Hidden items
                                will appear here on web and mobile.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="space-y-3">
                        {hiddenItems.map((item) => (
                            <Card key={item.item_key}>
                                <CardContent className="flex items-center justify-between gap-4 p-4">
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            {item.label}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {item.web_href}
                                        </p>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={restoring !== null}
                                        onClick={() => void restore(item)}
                                    >
                                        {restoring === item.item_key ? (
                                            <LoaderCircle className="animate-spin" />
                                        ) : (
                                            <Eye />
                                        )}
                                        Unhide
                                    </Button>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

UnhidePage.layout = {
    breadcrumbs: [
        {
            title: 'Unhide Page',
            href: '/settings/unhide-page',
        },
    ],
};
