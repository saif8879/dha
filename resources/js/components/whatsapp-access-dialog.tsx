import { Link } from '@inertiajs/react';
import { MessageCircleMore } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export type WhatsappAccess = {
    is_paid: boolean;
    free_limit: number;
    used: number;
    remaining: number;
    restricted: boolean;
    ai_provider: string;
    upgrade_url: string;
};

export default function WhatsappAccessDialog({ access }: { access: WhatsappAccess }) {
    const [open, setOpen] = useState(access.restricted);

    if (access.is_paid) {
        return null;
    }

    return (
        <>
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-950">
                <span className="flex items-center gap-2">
                    <MessageCircleMore className="h-4 w-4" />
                    Free WhatsApp chats: {access.used}/{access.free_limit} used · {access.ai_provider} AI
                </span>
                <Button size="sm" variant="outline" onClick={() => setOpen(true)}>
                    {access.restricted ? 'Unlock new chats' : 'View allowance'}
                </Button>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {access.restricted ? 'Free new-chat limit reached' : 'Your free WhatsApp allowance'}
                        </DialogTitle>
                        <DialogDescription>
                            {access.restricted
                                ? `Your ${access.free_limit} free customer chats remain available, but a new customer chat needs an upgrade. Paid plans remove this free-tier limit.`
                                : `${access.remaining} of ${access.free_limit} free customer chats remain. Free automated replies use Gemini by default.`}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button asChild>
                            <Link href={access.upgrade_url}>View plans</Link>
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
