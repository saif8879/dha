import { Head } from '@inertiajs/react';
import {
    ArrowLeft,
    ShieldAlert,
    CheckCircle2,
    ShieldCheck,
    Activity,
} from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

export default function PreventBan() {
    return (
        <>
            <Head title="WhatsApp Warmup Guide" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <div className="flex flex-col items-start gap-4 md:flex-row md:items-center md:justify-between">
                    <Heading
                        title="Prevent WhatsApp Bans"
                        description="Follow this 4-week maturity timeline to warm up your WhatsApp account safely."
                    />
                    <Button
                        variant="outline"
                        asChild
                        className="shrink-0 border-border bg-white text-foreground shadow-sm hover:bg-white"
                    >
                        <a href="/whatsapp/connections">
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Back to Connections
                        </a>
                    </Button>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="space-y-6 lg:col-span-2">
                        <Card className="border-border bg-white shadow-sm">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-foreground">
                                    <Activity className="h-5 w-5 text-muted-foreground" />
                                    The 4-Week Maturity Timeline
                                </CardTitle>
                                <CardDescription className="text-muted-foreground">
                                    A full 4-week gradual progression is
                                    required before you can safely use a new
                                    number with automation tools like
                                    whatsapp-web.js.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-6">
                                <div className="space-y-4">
                                    <TimelineStep
                                        days="Days 1–2"
                                        volume="0 messages"
                                        goal="Create the account, add a real profile photo, and write a bio. Do not link to whatsapp-web.js yet."
                                    />
                                    <TimelineStep
                                        days="Days 3–7"
                                        volume="5–10 messages"
                                        goal="Chat only with close friends, family, or saved contacts who are guaranteed to reply back."
                                    />
                                    <TimelineStep
                                        days="Days 8–14"
                                        volume="10–20 messages"
                                        goal="Link to whatsapp-web.js. Join 1 or 2 active public groups to generate natural incoming traffic."
                                    />
                                    <TimelineStep
                                        days="Days 15–30"
                                        volume="30–50 messages"
                                        goal="Slowly test cold messages to unsaved contacts. Ensure they reply; incoming text is the #1 trust factor."
                                    />
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    <div className="space-y-6">
                        <Card className="border-red-900/10 bg-red-50/50">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base text-red-900">
                                    <ShieldAlert className="h-5 w-5" />
                                    The 7-Day Sandbox
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="text-sm leading-relaxed text-red-800/80">
                                WhatsApp heavily monitors the metadata of all
                                new numbers during their first week.{' '}
                                <strong>
                                    Sending automated code blocks during this
                                    window triggers immediate bans.
                                </strong>
                            </CardContent>
                        </Card>

                        <Card className="border-border bg-white">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base text-foreground">
                                    <CheckCircle2 className="h-5 w-5 text-primary" />
                                    The Interaction Ratio
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="text-sm leading-relaxed text-muted-foreground">
                                The algorithm tracks your ratio of
                                sent-to-received messages. If you send 100 texts
                                and get 0 replies, you are flagged as a spam
                                bot. If you get 80 replies, your maturity rating
                                skyrockets.
                            </CardContent>
                        </Card>

                        <Card className="border-indigo-200/80 bg-gradient-to-br from-indigo-50 to-cyan-50 text-slate-900 shadow-[0_18px_45px_rgba(15,23,42,0.06)] dark:border-indigo-500/20 dark:from-indigo-500/10 dark:to-cyan-500/10 dark:text-white">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base text-slate-950 dark:text-white">
                                    <ShieldCheck className="h-5 w-5 text-primary" />
                                    Optimization Tip
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                                <p className="font-medium text-slate-900 dark:text-white">
                                    To mimic real human behavior:
                                </p>
                                <ul className="list-disc space-y-1 pl-4">
                                    <li>
                                        Warm up accounts manually on a phone
                                        first.
                                    </li>
                                    <li>
                                        Randomize typing delays in automation.
                                    </li>
                                    <li>Focus on getting replies.</li>
                                </ul>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

function TimelineStep({
    days,
    volume,
    goal,
}: {
    days: string;
    volume: string;
    goal: string;
}) {
    return (
        <div className="rounded-md border border-border bg-white p-4 transition-all duration-300 hover:border-primary/40 hover:shadow-sm">
            <div className="mb-2 flex items-center justify-between">
                <span className="font-medium text-foreground">{days}</span>
                <span className="rounded-full bg-primary/20 px-2.5 py-1 text-xs font-medium text-primary">
                    {volume}/day
                </span>
            </div>
            <p className="text-sm leading-relaxed text-muted-foreground">
                {goal}
            </p>
        </div>
    );
}
