import { Head } from '@inertiajs/react';
import {
    Bot,
    MessageSquareText,
    Sparkles,
    Pencil,
    FileText,
    Database,
    Trash2,
    Send,
    Loader2,
    Settings,
    UploadCloud,
    Link as LinkIcon,
    File,
    HelpCircle,
    X,
    RotateCw,
} from 'lucide-react';
import { useState, useEffect, useRef } from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
    CardFooter,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';
import { cn } from '@/lib/utils';
import type { BusinessProfile } from '@/types';

const FIRST_TRAINING_PROMPT =
    'If you have a website, enter the URL so we can pull business data and logo. If you do not have a website, upload the logo and the AI will ask the remaining business details in Q&A.';

type TrainingCompleteness = {
    percent: number;
    earned: number;
    total: number;
    categories: Array<{
        key: string;
        label: string;
        weight: number;
        percent: number;
        earned: number;
        complete: boolean;
        missing: string[];
    }>;
};

type InterviewState = {
    profile: BusinessProfile | null;
    currentQuestion: { id: string; question: string } | null;
    progress: {
        answered: number;
        total: number;
    };
    isComplete: boolean;
    completionPrompt?: string | null;
    completeness: TrainingCompleteness;
};

type ChatMessage = {
    id: string;
    role: 'assistant' | 'user';
    label: string;
    body: string;
    tone?: 'default' | 'success';
    index?: number;
};

type ScrapeError = {
    message: string;
    detail?: string;
    options?: string[];
};

type KnowledgeSource = {
    id: number;
    name: string;
    type: string;
    status: string;
    chunk_count: number;
    storage_disk?: string | null;
    error?: string | null;
    indexed_at?: string | null;
    config?: {
        original_filename?: string;
        page_count?: number;
        extraction_method?: string;
        approval_status?: string;
    };
};

type TrainingModelPlan = {
    key: string;
    label: string;
    provider: 'ollama' | 'gemini' | 'openai';
    model: string;
    inputCostPerMillion: number;
    outputCostPerMillion: number;
    estimatedInputTokens: number;
    estimatedOutputTokens: number;
};

const TRAINING_PLATFORM_FEE_PERCENT = 5;

function trainingErrorMessage(error: unknown, fallback = 'Unable to start the training.') {
    return error instanceof Error
        ? error.message.replace(/interview/gi, 'training')
        : fallback;
}
const TRAINING_MODEL_PLANS: TrainingModelPlan[] = [
    {
        key: 'ollama_gemma_free',
        label: 'Free local Â· Ollama Gemma',
        provider: 'ollama',
        model: 'gemma3:4b',
        inputCostPerMillion: 0,
        outputCostPerMillion: 0,
        estimatedInputTokens: 35000,
        estimatedOutputTokens: 8000,
    },
    {
        key: 'ollama_qwen_free',
        label: 'Free local Â· Ollama Qwen',
        provider: 'ollama',
        model: 'qwen2.5:7b',
        inputCostPerMillion: 0,
        outputCostPerMillion: 0,
        estimatedInputTokens: 35000,
        estimatedOutputTokens: 8000,
    },
    {
        key: 'gemini_flash',
        label: 'Gemini Flash Â· low cost',
        provider: 'gemini',
        model: 'gemini-2.5-flash',
        inputCostPerMillion: 0.30,
        outputCostPerMillion: 2.50,
        estimatedInputTokens: 35000,
        estimatedOutputTokens: 8000,
    },
    {
        key: 'gemini_pro',
        label: 'Gemini Pro Â· higher quality',
        provider: 'gemini',
        model: 'gemini-2.5-pro',
        inputCostPerMillion: 1.25,
        outputCostPerMillion: 10,
        estimatedInputTokens: 45000,
        estimatedOutputTokens: 10000,
    },
    {
        key: 'chatgpt_mini',
        label: 'ChatGPT Mini Â· low cost',
        provider: 'openai',
        model: 'gpt-4o-mini',
        inputCostPerMillion: 0.15,
        outputCostPerMillion: 0.6,
        estimatedInputTokens: 35000,
        estimatedOutputTokens: 8000,
    },
    {
        key: 'chatgpt_4o',
        label: 'ChatGPT 4o Â· balanced',
        provider: 'openai',
        model: 'gpt-4o',
        inputCostPerMillion: 2.5,
        outputCostPerMillion: 10,
        estimatedInputTokens: 35000,
        estimatedOutputTokens: 8000,
    },
    {
        key: 'chatgpt_41',
        label: 'ChatGPT 4.1 Â· deep extraction',
        provider: 'openai',
        model: 'gpt-4.1',
        inputCostPerMillion: 2,
        outputCostPerMillion: 8,
        estimatedInputTokens: 45000,
        estimatedOutputTokens: 10000,
    },
];

function estimateTrainingCost(plan: TrainingModelPlan) {
    const llmCost =
        (plan.estimatedInputTokens / 1_000_000) * plan.inputCostPerMillion +
        (plan.estimatedOutputTokens / 1_000_000) * plan.outputCostPerMillion;
    const platformFee = llmCost * (TRAINING_PLATFORM_FEE_PERCENT / 100);

    return {
        llmCost,
        platformFee,
        total: llmCost + platformFee,
    };
}

type Props = {
    profile: BusinessProfile | null;
    trainingCompleteness: TrainingCompleteness;
    rawOnboardingText: string | null;
    agent: {
        id: number;
        name: string;
        type: string;
        status: string;
        tone: string;
        instructions?: string | null;
        languages?: string[];
        version: number;
    };
    knowledgeSources: KnowledgeSource[];
    knowledgeStorage: 'mysql';
    trainingModelPlans?: Array<{
        key: string;
        label: string;
        provider: 'ollama' | 'gemini' | 'openai';
        model: string;
        input_cost_per_million: number;
        output_cost_per_million: number;
        estimated_input_tokens: number;
        estimated_output_tokens: number;
    }>;
    apiBase?: string;
    adminViewingUser?: { id: number; name: string; email: string };
};

export default function InterviewPage({
    profile,
    trainingCompleteness,
    agent,
    knowledgeSources,
    knowledgeStorage,
    trainingModelPlans,
    apiBase = '/api/interview',
    adminViewingUser,
}: Props) {
    const isAdminView = Boolean(adminViewingUser);
    const modelPlans = (trainingModelPlans?.length ? trainingModelPlans : [])
        .map((plan) => ({
            key: plan.key,
            label: plan.label,
            provider: plan.provider,
            model: plan.model,
            inputCostPerMillion: Number(plan.input_cost_per_million ?? 0),
            outputCostPerMillion: Number(plan.output_cost_per_million ?? 0),
            estimatedInputTokens: Number(plan.estimated_input_tokens ?? 35000),
            estimatedOutputTokens: Number(plan.estimated_output_tokens ?? 8000),
        }))
        .filter((plan) => plan.key && plan.model) as TrainingModelPlan[];
    const availableModelPlans = modelPlans.length ? modelPlans : TRAINING_MODEL_PLANS;
    const defaultModelPlanKey = availableModelPlans[0]?.key ?? 'ollama_gemma_free';
    const [state, setState] = useState<InterviewState>({
        profile,
        currentQuestion:
            profile?.interview_outline?.[
                (profile.interview_answers ?? []).length
            ] ?? null,
        progress: {
            answered: profile?.interview_answers?.length ?? 0,
            total: profile?.interview_outline?.length ?? 0,
        },
        isComplete: profile?.status === 'completed',
        completeness: trainingCompleteness,
    });
    const [answer, setAnswer] = useState('');
    const [busy, setBusy] = useState(false);
    const [agentName, setAgentName] = useState(agent.name);
    const [agentTone, setAgentTone] = useState(agent.tone);
    const [agentInstructions, setAgentInstructions] = useState(
        agent.instructions ?? '',
    );
    const [agentLanguages, setAgentLanguages] = useState(
        (agent.languages ?? ['en']).join(', '),
    );
    const [sourceName, setSourceName] = useState('');
    const [sourceType, setSourceType] = useState('text');
    const [sourceContent, setSourceContent] = useState('');
    const [sourceFile, setSourceFile] = useState<File | null>(null);
    const [knowledgeBusy, setKnowledgeBusy] = useState(false);
    const [knowledgeList, setKnowledgeList] = useState(knowledgeSources);
    const [pdfFiles, setPdfFiles] = useState<File[]>([]);
    const [pdfBusy, setPdfBusy] = useState(false);
    const [businessName, setBusinessName] = useState('');
    const [businessCategory, setBusinessCategory] = useState('');
    const [hasWebsite, setHasWebsite] = useState(true);
    const [businessWebsite, setBusinessWebsite] = useState('');
    const [businessLogo, setBusinessLogo] = useState<File | null>(null);
    const [selectedModelPlan, setSelectedModelPlan] = useState<TrainingModelPlan['key']>(defaultModelPlanKey);
    const [isStartMode, setIsStartMode] = useState(!profile);
    const [scrapeError, setScrapeError] = useState<ScrapeError | null>(null);

    // Edit state
    const [editingIndex, setEditingIndex] = useState<number | null>(null);
    const [editAnswerContent, setEditAnswerContent] = useState('');
    const [editBusy, setEditBusy] = useState(false);
    const [trainingText, setTrainingText] = useState(() =>
        formatTrainingText(profile?.interview_answers ?? []),
    );
    const [trainingBusy, setTrainingBusy] = useState(false);

    // Auto scroll chat
    const chatEndRef = useRef<HTMLDivElement>(null);
    const chatPanelRef = useRef<HTMLDivElement>(null);

    const isGenerating =
        state.profile?.status === 'in_progress' &&
        (!state.profile?.interview_outline ||
            state.profile.interview_outline.length === 0);
    const selectedPlan = availableModelPlans.find((plan) => plan.key === selectedModelPlan) ?? availableModelPlans[0];
    const selectedCost = estimateTrainingCost(selectedPlan);
    const showStartForm = isStartMode || !state.profile;

    useEffect(() => {
        if (!isGenerating) {
            return;
        }

        const interval = setInterval(async () => {
            try {
                const response =
                    await apiFetch<InterviewState>(apiBase);

                if (
                    response.profile?.interview_outline &&
                    response.profile.interview_outline.length > 0
                ) {
                    setState(response);
                }
            } catch {
                // ignore
            }
        }, 3000);

        return () => clearInterval(interval);
    }, [isGenerating]);

    const processingPdfCount = knowledgeList.filter(
        (source) =>
            source.type === 'pdf' &&
            ['pending', 'processing'].includes(source.status),
    ).length;
    useEffect(() => {
        if (processingPdfCount === 0) {
            return;
        }

        const interval = window.setInterval(async () => {
            try {
                setKnowledgeList(
                    await apiFetch<KnowledgeSource[]>(
                        '/api/v1/business-os/knowledge-sources',
                    ),
                );
            } catch {
                // Keep the last known state and retry while processing remains visible.
            }
        }, 3000);

        return () => window.clearInterval(interval);
    }, [processingPdfCount]);

    const messages = buildMessages(state);

    useEffect(() => {
        // Scroll to bottom of chat when new message arrives or state changes
        if (chatEndRef.current) {
            chatEndRef.current.scrollIntoView({ behavior: 'smooth' });
        }
    }, [state, isGenerating, messages?.length]);

    async function updateAgent() {
        setBusy(true);

        try {
            await apiFetch('/api/v1/agent', {
                method: 'PUT',
                body: JSON.stringify({
                    name: agentName,
                    tone: agentTone,
                    instructions: agentInstructions,
                    status:
                        agent.status === 'draft' ? 'published' : agent.status,
                    languages: agentLanguages
                        .split(',')
                        .map((value) => value.trim())
                        .filter(Boolean),
                }),
            });
            toast.success('Agent settings updated.');
        } catch {
            toast.error('Unable to update the agent.');
        } finally {
            setBusy(false);
        }
    }

    async function addKnowledge() {
        const body = new FormData();
        body.set('name', sourceName);
        body.set('type', sourceType);

        if (sourceType === 'url') {
            body.set('source_url', sourceContent);
        } else if (sourceType === 'file' && sourceFile) {
            body.set('file', sourceFile);
        } else {
            body.set('text', sourceContent);
        }

        setKnowledgeBusy(true);

        try {
            await apiFetch('/api/v1/business-os/knowledge-sources', {
                method: 'POST',
                body,
            });
            toast.success('Knowledge source processed.');
            setSourceName('');
            setSourceContent('');
            setSourceFile(null);
            window.location.reload();
        } catch {
            toast.error('Unable to process this knowledge source.');
        } finally {
            setKnowledgeBusy(false);
        }
    }

    function addPdfFiles(files: FileList | File[]) {
        const incoming = Array.from(files).filter(
            (file) =>
                file.type === 'application/pdf' ||
                file.name.toLowerCase().endsWith('.pdf'),
        );

        setPdfFiles((current) => {
            const merged = [...current];
            incoming.forEach((file) => {
                if (
                    !merged.some(
                        (item) =>
                            item.name === file.name && item.size === file.size,
                    )
                ) {
                    merged.push(file);
                }
            });

            return merged.slice(0, 10);
        });
    }

    async function uploadPdfs() {
        const body = new FormData();
        pdfFiles.forEach((file) => body.append('files[]', file));
        setPdfBusy(true);

        try {
            const response = await apiFetch<{ sources: KnowledgeSource[] }>(
                '/api/v1/business-os/knowledge-pdfs',
                {
                    method: 'POST',
                    body,
                },
            );
            setKnowledgeList((current) => [...response.sources, ...current]);
            setPdfFiles([]);
            toast.success(
                `${response.sources.length} PDF${response.sources.length === 1 ? '' : 's'} queued for processing.`,
            );
        } catch (error) {
            toast.error(
                trainingErrorMessage(
                    error,
                    'Unable to upload the selected PDFs.',
                ),
            );
        } finally {
            setPdfBusy(false);
        }
    }

    async function deleteKnowledge(id: number) {
        await apiFetch(`/api/v1/business-os/knowledge-sources/${id}`, {
            method: 'DELETE',
        });
        toast.success('Knowledge source removed.');
        setKnowledgeList((current) =>
            current.filter((source) => source.id !== id),
        );
    }

    async function reindexKnowledge(id: number) {
        await apiFetch(`/api/v1/business-os/knowledge-sources/${id}/reindex`, {
            method: 'POST',
            body: '{}',
        });
        toast.success('Knowledge source re-indexed.');
        setKnowledgeList((current) =>
            current.map((source) =>
                source.id === id
                    ? {
                          ...source,
                          status: 'pending',
                          error: null,
                          config: {
                              ...source.config,
                              approval_status: 'pending',
                          },
                      }
                    : source,
            ),
        );
    }

    function resetTrainingForm() {
        const structured = (state.profile?.structured_profile ?? {}) as Record<string, unknown>;
        const website = typeof structured.website === 'string' ? structured.website : '';
        const plan = structured.training_model_plan as { key?: TrainingModelPlan['key'] } | undefined;

        setBusinessName(typeof structured.business_name === 'string' ? structured.business_name : businessName);
        setBusinessCategory(typeof structured.business_category === 'string' ? structured.business_category : businessCategory);
        setBusinessWebsite(website);
        setHasWebsite(Boolean(website));
        setBusinessLogo(null);
        setSelectedModelPlan(plan?.key ?? defaultModelPlanKey);
        setIsStartMode(true);
        setState({
            profile: null,
            currentQuestion: null,
            progress: { answered: 0, total: 0 },
            isComplete: false,
            completeness: { ...trainingCompleteness, percent: 0, earned: 0, categories: trainingCompleteness.categories.map((category) => ({ ...category, percent: 0, earned: 0, complete: false })) },
        });
        setScrapeError(null);
        setAnswer('');
        setTrainingText('');
    }

    async function startTraining() {
        setBusy(true);

        try {
            const body = new FormData();
            body.append('has_website', hasWebsite ? '1' : '0');
            body.append('business_name', businessName);
            body.append('business_category', businessCategory);
            body.append('ai_model_plan', selectedModelPlan);

            if (hasWebsite) {
                body.append('website', businessWebsite);
            } else if (businessLogo) {
                body.append('logo', businessLogo);
            }

            const response = await apiFetch<InterviewState>(
                `${apiBase}/start`,
                {
                    method: 'POST',
                    body,
                },
            );
            const nextState = {
                ...response,
                currentQuestion:
                    response.currentQuestion ??
                    response.profile?.interview_outline?.[
                        response.profile?.interview_answers?.length ?? 0
                    ] ??
                    null,
            };

            setState(nextState);
            setIsStartMode(false);
            setScrapeError(null);
            setTrainingText(
                formatTrainingText(response.profile?.interview_answers ?? []),
            );
            setAnswer('');
            window.setTimeout(() => {
                chatPanelRef.current?.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start',
                });
            }, 0);
            toast.success('Business details saved. Step 3 training chat is ready.');
        } catch (error) {
            const payload = (error as { payload?: ScrapeError }).payload;

            if (payload?.options) {
                setScrapeError(payload);
            }

            toast.error(trainingErrorMessage(error));
        } finally {
            setBusy(false);
        }
    }

    async function submitAnswer(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!answer.trim()) {
            return;
        }

        const wasComplete = state.isComplete;
        setBusy(true);

        try {
            const response = await apiFetch<InterviewState>(
                `${apiBase}/answer`,
                {
                    method: 'POST',
                    body: JSON.stringify({ answer }),
                },
            );
            setState(response);
            setTrainingText(
                formatTrainingText(response.profile?.interview_answers ?? []),
            );
            setAnswer('');
            toast.success(
                response.isComplete
                    ? wasComplete
                        ? 'Additional information saved.'
                        : 'Business profile completed.'
                    : 'Answer saved.',
            );
        } catch (error) {
            toast.error(trainingErrorMessage(error, 'Unable to save your answer.'));
        } finally {
            setBusy(false);
        }
    }

    async function submitEdit(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (editingIndex === null) {
            return;
        }

        setEditBusy(true);

        try {
            const response = await apiFetch<InterviewState>(
                `${apiBase}/answer/${editingIndex}`,
                {
                    method: 'PUT',
                    body: JSON.stringify({ answer: editAnswerContent }),
                },
            );
            setState(response);
            setTrainingText(
                formatTrainingText(response.profile?.interview_answers ?? []),
            );
            setEditingIndex(null);
            setEditAnswerContent('');
            toast.success('Answer updated.');
        } catch (error) {
            toast.error(trainingErrorMessage(error, 'Unable to update your answer.'));
        } finally {
            setEditBusy(false);
        }
    }

    const openEditModal = (index: number, currentAnswer: string) => {
        setEditingIndex(index);
        setEditAnswerContent(currentAnswer);
    };

    async function saveTrainingData() {
        const entries = parseTrainingText(trainingText);
        const expectedCount = state.profile?.interview_answers?.length ?? 0;

        if (!entries || entries.length !== expectedCount) {
            toast.error(
                'Use one Question line and one Answer line for every entry, with a blank line between entries.',
            );

            return;
        }

        setTrainingBusy(true);

        try {
            const response = await apiFetch<InterviewState>(
                `${apiBase}/training-data`,
                {
                    method: 'PUT',
                    body: JSON.stringify({ entries }),
                },
            );
            setState(response);
            setTrainingText(
                formatTrainingText(response.profile?.interview_answers ?? []),
            );
            toast.success('All training data updated.');
        } catch (error) {
            toast.error(trainingErrorMessage(error, 'Unable to update the training data.'));
        } finally {
            setTrainingBusy(false);
        }
    }

    // UI Helpers
    const getSourceIcon = (type: string) => {
        switch (type) {
            case 'url':
                return <LinkIcon className="h-4 w-4" />;
            case 'file':
                return <File className="h-4 w-4" />;
            case 'faq':
                return <HelpCircle className="h-4 w-4" />;
            default:
                return <FileText className="h-4 w-4" />;
        }
    };

    return (
        <>
            <Head title="AI Training & Knowledge" />
            <div className="flex min-h-[calc(100vh-64px)] w-full flex-1 flex-col gap-5 rounded-2xl bg-slate-50 p-4 md:p-6">
                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-6">
                    <div className="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                        <div>
                            <Badge variant="outline" className="mb-3 rounded-full border-blue-200 bg-blue-50 text-blue-700">
                                <Bot className="mr-2 h-4 w-4" />
                                {agent.status} Agent
                            </Badge>
                            <h1 className="text-2xl font-bold tracking-tight text-slate-900 md:text-3xl">
                                {adminViewingUser ? `${adminViewingUser.name} Training` : 'AI Training'}
                            </h1>
                            <p className="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                                If a website is available, we will scan it and pull business data/logo. If not, upload the logo and AI Q&A training will start.
                            </p>
                        </div>
                    </div>
                </div>

                <Card className="overflow-hidden border-indigo-200/70 bg-white shadow-sm">
                    <CardHeader className="pb-3">
                        <div className="flex flex-wrap items-end justify-between gap-3">
                            <div><CardTitle className="text-lg">AI training completeness</CardTitle><CardDescription>Weighted business knowledge, workflows, policies and evaluation coverage.</CardDescription></div>
                            <div className="text-right"><div className="text-3xl font-bold text-indigo-700">{state.completeness.percent}%</div><div className="text-xs text-slate-500">{state.completeness.earned} / 100 points</div></div>
                        </div>
                        <div className="mt-3 h-3 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-gradient-to-r from-indigo-500 via-cyan-500 to-emerald-500" style={{ width: `${state.completeness.percent}%` }} /></div>
                    </CardHeader>
                    <CardContent className="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                        {state.completeness.categories.map((category) => <div key={category.key} className="rounded-xl border p-3"><div className="flex items-start justify-between gap-2"><span className="text-sm font-semibold">{category.label}</span><Badge variant={category.complete ? 'default' : 'outline'}>{category.earned}/{category.weight}</Badge></div><div className="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div className="h-full bg-indigo-500" style={{ width: `${category.percent}%` }} /></div>{!category.complete && category.missing.length > 0 && <p className="mt-2 text-xs text-slate-500">Missing: {category.missing.join(', ')}</p>}</div>)}
                    </CardContent>
                </Card>
                {/* Main Two-Column Layout */}
                <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(460px,1fr)] lg:gap-6">
                    {/* LEFT COLUMN: Step flow */}
                    <div className="order-1 flex flex-col gap-6 pb-10">
                        {/* ponytail: keep this page focused on training; advanced settings stay out of the step flow. */}
                        {false && !isAdminView && (
                        <>
                        {/* Agent Settings Card */}
                        <Card className="group overflow-hidden border-slate-200/60 bg-white/70 shadow-sm backdrop-blur-xl transition-shadow duration-300 hover:shadow-md">
                            <div className="h-1.5 w-full bg-gradient-to-r from-blue-400 to-primary"></div>
                            <CardHeader className="pb-4">
                                <CardTitle className="flex items-center gap-2.5 text-lg">
                                    <div className="rounded-lg bg-blue-50 p-2 text-blue-600 transition-transform group-hover:scale-105">
                                        <Settings className="h-5 w-5" />
                                    </div>
                                    Agent Personality
                                </CardTitle>
                                <CardDescription className="text-sm">
                                    Customize how {agent.name} communicates and
                                    its operational boundaries.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <label className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                                            Name
                                        </label>
                                        <Input
                                            value={agentName}
                                            onChange={(event) =>
                                                setAgentName(event.target.value)
                                            }
                                            placeholder="Agent name"
                                            className="border-slate-200 bg-white/50 transition-colors focus:border-primary/50"
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <label className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                                            Tone of Voice
                                        </label>
                                        <Input
                                            value={agentTone}
                                            onChange={(event) =>
                                                setAgentTone(event.target.value)
                                            }
                                            placeholder="Professional, Friendly, etc."
                                            className="border-slate-200 bg-white/50 transition-colors focus:border-primary/50"
                                        />
                                    </div>
                                </div>
                                <div className="space-y-1.5">
                                    <label className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                                        Supported Languages
                                    </label>
                                    <Input
                                        value={agentLanguages}
                                        onChange={(event) =>
                                            setAgentLanguages(
                                                event.target.value,
                                            )
                                        }
                                        placeholder="en, hi, es (comma separated)"
                                        className="border-slate-200 bg-white/50 transition-colors focus:border-primary/50"
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <label className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                                        Core Instructions & Boundaries
                                    </label>
                                    <Textarea
                                        value={agentInstructions}
                                        onChange={(event) =>
                                            setAgentInstructions(
                                                event.target.value,
                                            )
                                        }
                                        placeholder="How should the agent behave? What should it NOT do?"
                                        className="min-h-[100px] resize-none border-slate-200 bg-white/50 transition-colors focus:border-primary/50"
                                    />
                                </div>
                            </CardContent>
                            <CardFooter className="flex items-center justify-between border-t border-slate-100 bg-slate-50/80 px-6 py-4">
                                <div className="text-xs font-medium text-muted-foreground">
                                    Version {agent.version}
                                </div>
                                <Button
                                    onClick={updateAgent}
                                    disabled={busy}
                                    size="sm"
                                    className="rounded-full bg-primary px-5 text-white shadow-sm hover:bg-primary/90"
                                >
                                    Save Settings
                                </Button>
                            </CardFooter>
                        </Card>

                        {/* Knowledge Base Card */}
                        <Card className="group border-slate-200/60 bg-white/70 shadow-sm backdrop-blur-xl transition-shadow duration-300 hover:shadow-md">
                            <CardHeader className="pb-4">
                                <CardTitle className="flex items-center justify-between text-lg">
                                    <div className="flex items-center gap-2.5">
                                        <div className="rounded-lg bg-indigo-50 p-2 text-indigo-600 transition-transform group-hover:scale-105">
                                            <Database className="h-5 w-5" />
                                        </div>
                                        Knowledge Base
                                    </div>
                                    <Badge
                                        variant="outline"
                                        className="border-green-200 bg-green-50 text-green-700"
                                    >
                                        {knowledgeStorage === 'mysql'
                                            ? 'MySQL Active'
                                            : 'Active'}
                                    </Badge>
                                </CardTitle>
                                <CardDescription className="text-sm">
                                    Add custom data (text, URLs, files) for your
                                    agent to learn from.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-5">
                                <div className="space-y-4 rounded-xl border border-slate-100 bg-slate-50/80 p-4">
                                    <div className="grid gap-3 sm:grid-cols-[1fr_120px]">
                                        <Input
                                            value={sourceName}
                                            onChange={(event) =>
                                                setSourceName(
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Source name (e.g. Return Policy)"
                                            className="border-slate-200 bg-white"
                                        />
                                        <select
                                            className="h-10 rounded-md border border-slate-200 bg-white px-3 text-sm transition-all outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
                                            value={sourceType}
                                            onChange={(event) =>
                                                setSourceType(
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="text">Text</option>
                                            <option value="faq">FAQ</option>
                                            <option value="url">Web URL</option>
                                            <option value="file">File</option>
                                        </select>
                                    </div>
                                    {sourceType === 'file' ? (
                                        <div className="flex w-full items-center justify-center">
                                            <label className="flex h-24 w-full cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-200 bg-white transition-colors hover:bg-slate-50">
                                                <div className="flex flex-col items-center justify-center pt-5 pb-6">
                                                    <UploadCloud className="mb-2 h-6 w-6 text-slate-400" />
                                                    <p className="text-xs text-slate-500">
                                                        <span className="font-medium">
                                                            Click to upload
                                                        </span>{' '}
                                                        or drag and drop
                                                    </p>
                                                    <p className="mt-1 text-[10px] text-slate-400">
                                                        .txt, .csv, .json, .pdf,
                                                        .docx
                                                    </p>
                                                </div>
                                                <Input
                                                    type="file"
                                                    className="hidden"
                                                    accept=".txt,.csv,.json,.pdf,.doc,.docx"
                                                    onChange={(event) =>
                                                        setSourceFile(
                                                            event.target
                                                                .files?.[0] ??
                                                                null,
                                                        )
                                                    }
                                                />
                                            </label>
                                            {sourceFile && (
                                                <div className="ml-3 flex items-center rounded bg-primary/10 px-2 py-1 text-xs font-medium text-primary">
                                                    <File className="mr-1 h-3 w-3" />{' '}
                                                    {sourceFile?.name}
                                                </div>
                                            )}
                                        </div>
                                    ) : (
                                        <Textarea
                                            value={sourceContent}
                                            onChange={(event) =>
                                                setSourceContent(
                                                    event.target.value,
                                                )
                                            }
                                            placeholder={
                                                sourceType === 'url'
                                                    ? 'https://example.com/help'
                                                    : 'Paste your knowledge text or FAQs here...'
                                            }
                                            className="min-h-[80px] resize-none border-slate-200 bg-white text-sm"
                                        />
                                    )}
                                    <Button
                                        onClick={addKnowledge}
                                        disabled={
                                            knowledgeBusy ||
                                            !sourceName ||
                                            (sourceType !== 'file' &&
                                                !sourceContent) ||
                                            (sourceType === 'file' &&
                                                !sourceFile)
                                        }
                                        className="w-full bg-slate-900 text-white shadow-sm hover:bg-slate-800"
                                    >
                                        {knowledgeBusy ? (
                                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                        ) : (
                                            <Database className="mr-2 h-4 w-4" />
                                        )}
                                        {knowledgeBusy
                                            ? 'Processing...'
                                            : 'Add Knowledge Source'}
                                    </Button>
                                </div>

                                {knowledgeList.some((source) => source.type !== 'pdf') && (
                                    <div className="space-y-3">
                                        <h4 className="pl-1 text-xs font-medium tracking-wider text-muted-foreground uppercase">
                                            Indexed Sources
                                        </h4>
                                        <div className="custom-scrollbar max-h-60 space-y-2 overflow-y-auto pr-1">
                                            {knowledgeList.filter((source) => source.type !== 'pdf').map((source) => (
                                                <div
                                                    key={source.id}
                                                    className="group flex items-center justify-between rounded-xl border border-slate-100 bg-white p-3 shadow-sm transition-colors hover:border-slate-300"
                                                >
                                                    <div className="flex items-center gap-3 overflow-hidden">
                                                        <div className="rounded bg-slate-50 p-2 text-slate-500">
                                                            {getSourceIcon(
                                                                source.type,
                                                            )}
                                                        </div>
                                                        <div className="overflow-hidden">
                                                            <div className="truncate text-sm font-medium text-slate-800">
                                                                {source.name}
                                                            </div>
                                                            <div className="mt-0.5 flex items-center gap-2 text-[11px] font-medium text-slate-500">
                                                                <span className="capitalize">
                                                                    {
                                                                        source.type
                                                                    }
                                                                </span>
                                                                <span className="h-1 w-1 rounded-full bg-slate-300"></span>
                                                                <span
                                                                    className={
                                                                        source.status ===
                                                                        'ready'
                                                                            ? 'text-green-600'
                                                                            : 'text-amber-600'
                                                                    }
                                                                >
                                                                    {
                                                                        source.status
                                                                    }
                                                                </span>
                                                                <span className="h-1 w-1 rounded-full bg-slate-300"></span>
                                                                <span>
                                                                    {
                                                                        source.chunk_count
                                                                    }{' '}
                                                                    chunks
                                                                </span>
                                                            </div>
                                                            {source.error && (
                                                                <div className="mt-0.5 truncate text-[11px] font-medium text-red-500">
                                                                    {
                                                                        source.error
                                                                    }
                                                                </div>
                                                            )}
                                                        </div>
                                                    </div>
                                                    <div className="flex gap-1 opacity-100 transition-opacity lg:opacity-0 lg:group-hover:opacity-100">
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            className="h-8 w-8 text-slate-400 hover:bg-primary/10 hover:text-primary"
                                                            onClick={() =>
                                                                reindexKnowledge(
                                                                    source.id,
                                                                )
                                                            }
                                                            title="Re-index"
                                                        >
                                                            <Database className="h-4 w-4" />
                                                        </Button>
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            className="h-8 w-8 text-slate-400 hover:bg-red-50 hover:text-red-600"
                                                            onClick={() =>
                                                                deleteKnowledge(
                                                                    source.id,
                                                                )
                                                            }
                                                            title="Delete"
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </Button>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        </>
                        )}

                        {!isAdminView && (
                        /* PDF Knowledge Card */
                                <Card className="border-indigo-200/70 bg-gradient-to-br from-white to-indigo-50/50 shadow-sm">
                                    <CardHeader className="pb-4">
                                        <CardTitle className="flex items-center gap-2.5 text-lg">
                                            <div className="rounded-lg bg-indigo-100 p-2 text-indigo-700">
                                                <FileText className="h-5 w-5" />
                                            </div>
                                            Upload PDF Knowledge
                                        </CardTitle>
                                        <CardDescription>
                                            Upload up to 10 PDFs at once. Text
                                            and scanned English/Hindi pages are
                                            processed privately and added to AI
                                            replies.
                                        </CardDescription>
                                    </CardHeader>
                                    <CardContent className="space-y-4">
                                        <label
                                            className="flex min-h-28 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-indigo-200 bg-white/80 p-4 text-center transition-colors hover:border-indigo-400 hover:bg-indigo-50"
                                            onDragOver={(event) =>
                                                event.preventDefault()
                                            }
                                            onDrop={(event) => {
                                                event.preventDefault();
                                                addPdfFiles(
                                                    event.dataTransfer.files,
                                                );
                                            }}
                                        >
                                            <UploadCloud className="mb-2 h-7 w-7 text-indigo-500" />
                                            <span className="text-sm font-medium text-slate-800">
                                                Choose PDFs or drag and drop
                                            </span>
                                            <span className="mt-1 text-xs text-slate-500">
                                                PDF only - 20 MB each - maximum
                                                100 pages
                                            </span>
                                            <Input
                                                type="file"
                                                accept="application/pdf,.pdf"
                                                multiple
                                                className="hidden"
                                                onChange={(event) => {
                                                    if (event.target.files) {
                                                        addPdfFiles(
                                                            event.target.files,
                                                        );
                                                    }

                                                    event.target.value = '';
                                                }}
                                            />
                                        </label>

                                        {pdfFiles.length > 0 && (
                                            <div className="space-y-2">
                                                {pdfFiles.map((file, index) => (
                                                    <div
                                                        key={`${file.name}-${file.size}`}
                                                        className="flex items-center justify-between rounded-lg border bg-white px-3 py-2"
                                                    >
                                                        <div className="min-w-0">
                                                            <div className="truncate text-sm font-medium text-slate-800">
                                                                {file.name}
                                                            </div>
                                                            <div className="text-xs text-slate-500">
                                                                {(
                                                                    file.size /
                                                                    1024 /
                                                                    1024
                                                                ).toFixed(
                                                                    1,
                                                                )}{' '}
                                                                MB
                                                            </div>
                                                        </div>
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            className="h-7 w-7"
                                                            onClick={() =>
                                                                setPdfFiles(
                                                                    (files) =>
                                                                        files.filter(
                                                                            (
                                                                                _,
                                                                                itemIndex,
                                                                            ) =>
                                                                                itemIndex !==
                                                                                index,
                                                                        ),
                                                                )
                                                            }
                                                        >
                                                            <X className="h-4 w-4" />
                                                        </Button>
                                                    </div>
                                                ))}
                                                <Button
                                                    className="w-full"
                                                    disabled={pdfBusy}
                                                    onClick={uploadPdfs}
                                                >
                                                    {pdfBusy ? (
                                                        <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                    ) : (
                                                        <UploadCloud className="mr-2 h-4 w-4" />
                                                    )}
                                                    {pdfBusy
                                                        ? 'Uploading PDFs...'
                                                        : `Upload ${pdfFiles.length} PDF${pdfFiles.length === 1 ? '' : 's'}`}
                                                </Button>
                                            </div>
                                        )}

                                        {knowledgeList.some(
                                            (source) => source.type === 'pdf',
                                        ) && (
                                            <div className="space-y-2 border-t border-indigo-100 pt-4">
                                                {knowledgeList
                                                    .filter(
                                                        (source) =>
                                                            source.type ===
                                                            'pdf',
                                                    )
                                                    .map((source) => (
                                                        <div
                                                            key={source.id}
                                                            className="rounded-xl border border-slate-200 bg-white p-3 shadow-sm"
                                                        >
                                                            <div className="flex items-start justify-between gap-3">
                                                                <div className="min-w-0">
                                                                    <div className="truncate text-sm font-semibold text-slate-800">
                                                                        {source
                                                                            .config
                                                                            ?.original_filename ??
                                                                            source.name}
                                                                    </div>
                                                                    <div className="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                                                        <Badge
                                                                            variant="outline"
                                                                            className={cn(
                                                                                source.status ===
                                                                                    'ready' &&
                                                                                    'border-green-200 bg-green-50 text-green-700',
                                                                                source.status ===
                                                                                    'failed' &&
                                                                                    'border-red-200 bg-red-50 text-red-700',
                                                                            )}
                                                                        >
                                                                            {[
                                                                                'pending',
                                                                                'processing',
                                                                            ].includes(
                                                                                source.status,
                                                                            ) && (
                                                                                <Loader2 className="mr-1 h-3 w-3 animate-spin" />
                                                                            )}
                                                                            {
                                                                                source.status
                                                                            }
                                                                        </Badge>
                                                                        {source
                                                                            .config
                                                                            ?.page_count ? (
                                                                            <span>
                                                                                {
                                                                                    source
                                                                                        .config
                                                                                        .page_count
                                                                                }{' '}
                                                                                pages
                                                                            </span>
                                                                        ) : null}
                                                                        {source.chunk_count >
                                                                        0 ? (
                                                                            <span>
                                                                                {
                                                                                    source.chunk_count
                                                                                }{' '}
                                                                                chunks
                                                                            </span>
                                                                        ) : null}
                                                                        {source
                                                                            .config
                                                                            ?.extraction_method ? (
                                                                            <span>
                                                                                {source.config.extraction_method.replaceAll(
                                                                                    '_',
                                                                                    ' ',
                                                                                )}
                                                                            </span>
                                                                        ) : null}
                                                                    </div>
                                                                    {source.error && (
                                                                        <p className="mt-2 text-xs text-red-600">
                                                                            {
                                                                                source.error
                                                                            }
                                                                        </p>
                                                                    )}
                                                                    {source
                                                                        .config
                                                                        ?.extraction_method ===
                                                                        'ocr_aws' && (
                                                                        <p className="mt-2 text-xs text-amber-700">
                                                                            AWS
                                                                            Textract
                                                                            OCR
                                                                            supports
                                                                            English
                                                                            documents
                                                                            only;
                                                                            use
                                                                            local,
                                                                            Google,
                                                                            or
                                                                            Azure
                                                                            for
                                                                            Hindi
                                                                            scans.
                                                                        </p>
                                                                    )}
                                                                </div>
                                                                <div className="flex shrink-0 gap-1">
                                                                    <Button
                                                                        size="icon"
                                                                        variant="ghost"
                                                                        className="h-8 w-8"
                                                                        title="Retry processing"
                                                                        onClick={() =>
                                                                            reindexKnowledge(
                                                                                source.id,
                                                                            )
                                                                        }
                                                                    >
                                                                        <RotateCw className="h-4 w-4" />
                                                                    </Button>
                                                                    <Button
                                                                        size="icon"
                                                                        variant="ghost"
                                                                        className="h-8 w-8 text-red-500 hover:text-red-700"
                                                                        title="Delete PDF and knowledge"
                                                                        onClick={() =>
                                                                            deleteKnowledge(
                                                                                source.id,
                                                                            )
                                                                        }
                                                                    >
                                                                        <Trash2 className="h-4 w-4" />
                                                                    </Button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    ))}
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>
                        )}

                                {/* Training Source Card */}
                        <Card className="overflow-hidden rounded-2xl border-slate-200 bg-white shadow-sm">
                            <CardHeader className="border-b border-slate-100 bg-white pb-4">
                                <CardTitle className="flex items-center gap-2.5 text-lg text-slate-900">
                                    <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                        <FileText className="h-5 w-5" />
                                    </div>
                                    Start Training
                                </CardTitle>
                                <CardDescription className="text-sm">
                                    Use website scan when available, otherwise upload a logo.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-5 p-5">
                                <div className="space-y-3">
                                    {[
                                        ['1', 'Enter business details', state.profile ? 'Done' : 'Active'],
                                        ['2', hasWebsite ? 'Website data/logo will be AI-scraped' : 'Logo file will be saved', scrapeError ? 'Error' : state.profile ? 'Done' : 'Next'],
                                        ['3', 'AI Q&A chat will start', state.currentQuestion ? 'Active' : state.profile ? 'Ready' : 'Next'],
                                    ].map(([number, title, status]) => (
                                        <div key={number} className="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                            <div className={cn(
                                                'flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold',
                                                status === 'Done' ? 'bg-green-100 text-green-700' : status === 'Error' ? 'bg-red-100 text-red-700' : status === 'Active' ? 'bg-blue-600 text-white' : 'bg-white text-slate-500',
                                            )}>{number}</div>
                                            <div className="flex-1">
                                                <div className="text-sm font-semibold text-slate-900">{title}</div>
                                                <div className="text-xs text-slate-500">{status}</div>
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                {showStartForm && (
                                    <div className="space-y-4 rounded-2xl border border-slate-200 bg-white p-4">
                                        <div className="space-y-1.5">
                                            <label className="text-sm font-medium text-slate-700">Business name</label>
                                            <Input
                                                value={businessName}
                                                onChange={(event) => setBusinessName(event.target.value)}
                                                placeholder="Business name"
                                                className="h-11 rounded-xl border-slate-200 bg-white"
                                            />
                                        </div>
                                        <div className="space-y-1.5">
                                            <label className="text-sm font-medium text-slate-700">Business category</label>
                                            <Input
                                                value={businessCategory}
                                                onChange={(event) => setBusinessCategory(event.target.value)}
                                                placeholder="Business category"
                                                className="h-11 rounded-xl border-slate-200 bg-white"
                                            />
                                        </div>
                                        <div className="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1 text-sm font-medium">
                                            <button
                                                type="button"
                                                className={cn('rounded-lg px-3 py-2', hasWebsite ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500')}
                                                onClick={() => { setHasWebsite(true); setScrapeError(null); }}
                                            >
                                                Website available
                                            </button>
                                            <button
                                                type="button"
                                                className={cn('rounded-lg px-3 py-2', !hasWebsite ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500')}
                                                onClick={() => { setHasWebsite(false); setScrapeError(null); }}
                                            >
                                                No website
                                            </button>
                                        </div>
                                        {hasWebsite ? (
                                            <div className="space-y-1.5">
                                                <label className="text-sm font-medium text-slate-700">Business website</label>
                                                <Input
                                                    type="url"
                                                    value={businessWebsite}
                                                    onChange={(event) => { setBusinessWebsite(event.target.value); setScrapeError(null); }}
                                                    placeholder="https://yourwebsite.com"
                                                    className="h-11 rounded-xl border-slate-200 bg-white"
                                                />
                                                <p className="text-xs text-slate-500">Business data and logo will be scanned from the website.</p>
                                            </div>
                                        ) : (
                                            <div className="space-y-1.5">
                                                <label className="text-sm font-medium text-slate-700">Business logo</label>
                                                <Input
                                                    type="file"
                                                    accept="image/*"
                                                    onChange={(event) => setBusinessLogo(event.target.files?.[0] ?? null)}
                                                    className="h-11 rounded-xl border-slate-200 bg-white"
                                                />
                                                <p className="text-xs text-slate-500">If there is no website, upload the logo; the AI chat will ask the remaining business details.</p>
                                            </div>
                                        )}

                                        <div className="space-y-3 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                                            <div className="flex items-start justify-between gap-3">
                                                <div>
                                                    <div className="text-sm font-semibold text-slate-900">AI model pricing</div>
                                                    <p className="mt-1 text-xs text-slate-600">
                                                        Pay-as-you-go billing: selected LLM cost + {TRAINING_PLATFORM_FEE_PERCENT}% platform fee. Free local Ollama models stay $0; paid Gemini/ChatGPT models use the configured central/provider account.
                                                    </p>
                                                </div>
                                                <Badge className="rounded-full bg-white text-blue-700 shadow-sm">Pay as you go</Badge>
                                            </div>
                                            <div className="grid gap-2">
                                                {availableModelPlans.map((plan) => {
                                                    const cost = estimateTrainingCost(plan);

                                                    return (
                                                        <button
                                                            key={plan.key}
                                                            type="button"
                                                            onClick={() => setSelectedModelPlan(plan.key)}
                                                            className={cn(
                                                                'flex items-center justify-between rounded-xl border p-3 text-left transition',
                                                                selectedModelPlan === plan.key
                                                                    ? 'border-blue-500 bg-white shadow-sm ring-2 ring-blue-100'
                                                                    : 'border-slate-200 bg-white/70 hover:border-blue-200',
                                                            )}
                                                        >
                                                            <div>
                                                                <div className="text-sm font-semibold text-slate-900">{plan.label}</div>
                                                                <div className="text-xs text-slate-500">{plan.provider.toUpperCase()} Â· {plan.model} Â· approx {plan.estimatedInputTokens.toLocaleString()} input + {plan.estimatedOutputTokens.toLocaleString()} output tokens</div>
                                                            </div>
                                                            <div className="text-right">
                                                                <div className="text-sm font-bold text-slate-900">${cost.total.toFixed(2)}</div>
                                                                <div className="text-[11px] text-slate-500">LLM ${cost.llmCost.toFixed(2)} + fee</div>
                                                            </div>
                                                        </button>
                                                    );
                                                })}
                                            </div>
                                            <div className="rounded-xl bg-white p-3 text-xs text-slate-600">
                                                Selected: <span className="font-semibold text-slate-900">{selectedPlan.provider.toUpperCase()} / {selectedPlan.model}</span> Â· tentative payable cost <span className="font-semibold text-slate-900">${selectedCost.total.toFixed(2)}</span>. Final charge can change if website pages/tokens are higher.
                                            </div>
                                        </div>
                                    </div>
                                )}

                                {scrapeError && (
                                    <div className="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                                        <div className="font-semibold">{scrapeError.message}</div>
                                        {scrapeError.detail && (
                                            <div className="mt-1 text-xs text-red-700">{scrapeError.detail}</div>
                                        )}
                                        <ul className="mt-3 list-disc space-y-1 pl-5 text-xs">
                                            {(scrapeError.options ?? []).map((option) => (
                                                <li key={option}>{option}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}

                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                    <Button
                                        type="button"
                                        className="h-11 w-full rounded-xl bg-blue-600 text-white shadow-sm hover:bg-blue-700"
                                        onClick={showStartForm ? startTraining : resetTrainingForm}
                                        disabled={busy || (showStartForm && (!businessName.trim() || !businessCategory.trim() || (hasWebsite ? !businessWebsite.trim() : !businessLogo)))}
                                    >
                                        <Sparkles className="mr-2 h-4 w-4" />
                                        {state.profile
                                            ? 'Restart Training'
                                            : hasWebsite
                                                ? 'Save & Start Step 3 Chat'
                                                : 'Save Logo & Start Step 3 Chat'}
                                    </Button>

                                    {state.profile && (
                                        <Badge
                                            variant={
                                                state.isComplete
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            className={cn(
                                                'rounded-full px-3 py-1 text-xs font-medium tracking-wider uppercase',
                                                state.isComplete
                                                    ? 'border-transparent bg-green-100 text-green-700 hover:bg-green-200'
                                                    : 'border-slate-200 bg-white text-slate-500 shadow-sm',
                                            )}
                                        >
                                            {state.isComplete
                                                ? 'Profile Complete'
                                                : `Progress: ${state.progress.answered} / ${state.progress.total || 0}`}
                                        </Badge>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    {/* RIGHT COLUMN: Chat Interface */}
                    <div ref={chatPanelRef} className="sticky top-6 order-2 flex h-[700px] flex-col lg:h-[calc(100vh-140px)]">
                        <Card className="flex h-full flex-1 flex-col overflow-hidden rounded-2xl border-slate-200 bg-white shadow-sm">
                            {/* Chat Header */}
                            <div className="z-10 flex shrink-0 items-center justify-between border-b border-slate-100 bg-white px-5 py-4">
                                <div className="flex items-center gap-3">
                                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-tr from-primary to-blue-400 text-white shadow-sm ring-2 ring-primary/20">
                                        <Bot className="h-5 w-5" />
                                    </div>
                                    <div>
                                        <h3 className="leading-tight font-medium text-slate-800">
                                            Continuous AI Training Chat
                                        </h3>
                                        <p className="mt-0.5 flex items-center gap-1.5 text-xs font-medium text-slate-500">
                                            <span className="relative flex h-2 w-2">
                                                <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                                                <span className="relative inline-flex h-2 w-2 rounded-full bg-green-500"></span>
                                            </span>
                                            {state.isComplete
                                                ? 'Analysis finished'
                                                : 'Ready for training'}
                                        </p>
                                    </div>
                                </div>
                                <Badge
                                    variant="secondary"
                                    className="border-transparent bg-slate-100 text-[10px] font-medium tracking-wider text-slate-600 uppercase"
                                >
                                    Verbatim Transcript
                                </Badge>
                            </div>

                            {/* Chat Messages Area */}
                            <div className="custom-scrollbar relative flex-1 space-y-6 overflow-y-auto bg-slate-50 p-4 sm:p-6">
                                {isGenerating ? (
                                    <div className="absolute inset-0 z-10 flex flex-col items-center justify-center space-y-4 bg-[#F8FAFC]/80 backdrop-blur-sm">
                                        <div className="relative">
                                            <div className="absolute inset-0 animate-pulse rounded-full bg-primary/20 blur-xl"></div>
                                            <Bot className="relative h-12 w-12 animate-bounce text-primary" />
                                        </div>
                                        <div className="max-w-[250px] text-center">
                                            <h3 className="text-lg font-medium text-slate-800">
                                                Analyzing Data
                                            </h3>
                                            <p className="mt-1 text-sm text-slate-500">
                                                Generating your tailored
                                                training plan. Please hold
                                                on...
                                            </p>
                                        </div>
                                    </div>
                                ) : messages.length === 0 ? (
                                    <div className="mx-auto flex h-full max-w-md flex-col items-center justify-center space-y-4 text-center text-slate-500">
                                        <div className="mb-2 flex h-16 w-16 items-center justify-center rounded-2xl border border-slate-100 bg-white shadow-sm">
                                            <MessageSquareText className="h-8 w-8 text-primary/40" />
                                        </div>
                                        <h3 className="font-medium text-slate-700">
                                            No Chat History
                                        </h3>
                                        <p className="text-sm leading-relaxed">
                                            Start the training on the left to
                                            begin the interactive flow. Your
                                            agent will ask targeted questions to
                                            build its knowledge profile.
                                        </p>
                                    </div>
                                ) : (
                                    <div className="space-y-6 pb-4">
                                        {messages.map((message) => (
                                            <ChatBubble
                                                key={message.id}
                                                message={message}
                                                onEdit={openEditModal}
                                            />
                                        ))}
                                        <div ref={chatEndRef} />
                                    </div>
                                )}
                            </div>

                            {/* Chat Input Area */}
                            <div className="shrink-0 border-t border-white/70 bg-white/85 p-4 backdrop-blur">
                                {state.currentQuestion || state.isComplete ? (
                                    <form
                                        className="relative"
                                        onSubmit={submitAnswer}
                                    >
                                        <Textarea
                                            value={answer}
                                            onChange={(event) =>
                                                setAnswer(event.target.value)
                                            }
                                            placeholder={state.isComplete ? 'Add any extra business information (optional)...' : 'Type your detailed answer here...'}
                                            className="min-h-[90px] w-full resize-none rounded-xl border-slate-200 bg-slate-50 px-4 py-3 pr-14 text-sm text-slate-800 shadow-inner transition-all placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-primary/20"
                                            required
                                            onKeyDown={(e) => {
                                                if (
                                                    e.key === 'Enter' &&
                                                    !e.shiftKey
                                                ) {
                                                    e.preventDefault();
                                                    submitAnswer(e as any);
                                                }
                                            }}
                                        />
                                        <Button
                                            type="submit"
                                            disabled={busy || !answer.trim()}
                                            className="absolute right-3 bottom-3 h-10 w-10 rounded-full bg-primary p-0 text-white shadow-md transition-transform hover:bg-primary/90 active:scale-95 disabled:opacity-50 disabled:active:scale-100"
                                        >
                                            {busy ? (
                                                <Loader2 className="h-4 w-4 animate-spin" />
                                            ) : (
                                                <Send className="ml-0.5 h-4 w-4" />
                                            )}
                                        </Button>
                                    </form>
                                ) : (
                                    <div className="flex h-[90px] items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400">
                                        Waiting for training to start...
                                    </div>
                                )}
                            </div>
                        </Card>
                    </div>
                </div>
            </div>

            {/* Edit Answer Modal */}
            <Dialog
                open={editingIndex !== null}
                onOpenChange={(open) => !open && setEditingIndex(null)}
            >
                <DialogContent className="rounded-xl sm:max-w-[500px]">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <Pencil className="h-4 w-4 text-primary" />
                            Edit Your Answer
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-4 pt-4">
                        <Textarea
                            value={editAnswerContent}
                            onChange={(event) =>
                                setEditAnswerContent(event.target.value)
                            }
                            placeholder="Edit your answer here..."
                            className="min-h-[150px] resize-none rounded-lg border-slate-200 text-sm focus-visible:border-primary focus-visible:ring-primary/20"
                            required
                        />
                        <DialogFooter className="gap-2 sm:gap-0">
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={() => setEditingIndex(null)}
                                className="rounded-full"
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={editBusy}
                                className="rounded-full bg-primary px-6 shadow-sm hover:bg-primary/90"
                            >
                                {editBusy && (
                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                )}
                                Save Changes
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Custom Scrollbar Styles */}
            <style
                dangerouslySetInnerHTML={{
                    __html: `
                .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
                .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
                .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
                .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
            `,
                }}
            />
        </>
    );
}

function buildMessages(state: InterviewState): ChatMessage[] {
    const messages: ChatMessage[] = [];
    const answers = state.profile?.interview_answers ?? [];

    if (!state.profile) {
        messages.push({
            id: 'assistant-training-start-preview',
            role: 'assistant',
            label: 'AI Trainer',
            body: FIRST_TRAINING_PROMPT,
        });
    }

    answers.forEach((entry, index) => {
        messages.push({
            id: `assistant-${entry.id}-${index}`,
            role: 'assistant',
            label: 'AI Trainer',
            body: entry.question,
        });
        messages.push({
            id: `user-${entry.id}-${index}`,
            role: 'user',
            label: 'You',
            body: entry.answer,
            index: index,
        });
    });

    if (state.currentQuestion) {
        messages.push({
            id: `assistant-current-${state.currentQuestion.id}`,
            role: 'assistant',
            label: 'AI Trainer',
            body: state.currentQuestion.question,
        });
    }

    if (state.isComplete) {
        messages.push({
            id: 'assistant-complete',
            role: 'assistant',
            label: 'AI Trainer',
            body: state.completionPrompt?.trim() ||
                'You can share any new or updated business information here at any time.',
            tone: 'success',
        });
    }

    return messages;
}

type TrainingEntry = {
    question: string;
    answer: string;
};

function formatTrainingText(entries: TrainingEntry[]): string {
    return entries
        .map(
            (entry) =>
                `Question: ${entry.question.replace(/\s*\n+\s*/g, ' ').trim()}\nAnswer: ${entry.answer.replace(/\s*\n+\s*/g, ' ').trim()}`,
        )
        .join('\n\n');
}

function parseTrainingText(text: string): TrainingEntry[] | null {
    const blocks = text
        .replace(/\r\n/g, '\n')
        .trim()
        .split(/\n\s*\n/)
        .filter((block) => block.trim());

    const entries: TrainingEntry[] = [];

    for (const block of blocks) {
        const lines = block.split('\n');

        if (lines.length !== 2) {
            return null;
        }

        const questionMatch = lines[0].match(/^Question:\s*(.+)$/i);
        const answerMatch = lines[1].match(/^Answer:\s*(.+)$/i);

        if (!questionMatch || !answerMatch) {
            return null;
        }

        entries.push({
            question: questionMatch[1].trim(),
            answer: answerMatch[1].trim(),
        });
    }

    return entries.length > 0 ? entries : null;
}

function ChatBubble({
    message,
    onEdit,
}: {
    message: ChatMessage;
    onEdit: (index: number, content: string) => void;
}) {
    const isAssistant = message.role === 'assistant';
    const isUser = message.role === 'user';

    return (
        <div
            className={cn(
                'group flex w-full animate-in duration-300 fade-in slide-in-from-bottom-2',
                isAssistant ? 'justify-start' : 'justify-end',
            )}
        >
            <div
                className={cn(
                    'flex max-w-[85%] gap-3 md:max-w-[75%]',
                    isAssistant ? 'flex-row' : 'flex-row-reverse',
                )}
            >
                {/* Avatar */}
                <div className="mt-1 shrink-0">
                    {isAssistant ? (
                        <div className="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-b from-blue-500 to-primary text-white shadow-sm ring-2 ring-white">
                            <Bot className="h-4 w-4" />
                        </div>
                    ) : (
                        <div className="flex h-8 w-8 items-center justify-center rounded-full bg-slate-800 text-white shadow-sm ring-2 ring-white">
                            <span className="text-xs font-medium">You</span>
                        </div>
                    )}
                </div>

                {/* Bubble Content */}
                <div className="flex flex-col gap-1">
                    <div
                        className={cn(
                            'flex items-center gap-2 text-[11px] font-medium tracking-wider text-slate-400 uppercase',
                            isUser && 'justify-end',
                        )}
                    >
                        <span>{message.label}</span>
                    </div>

                    <div
                        className={cn(
                            'relative rounded-2xl px-4 py-3 text-[15px] leading-relaxed shadow-sm',
                            isAssistant
                                ? message.tone === 'success'
                                    ? 'rounded-tl-sm border border-green-200 bg-green-50 text-green-800'
                                    : 'rounded-tl-sm border border-indigo-100 bg-white/95 text-slate-700 shadow-lg shadow-indigo-100/40'
                                : 'rounded-tr-sm border border-transparent bg-gradient-to-br from-indigo-600 to-fuchsia-600 text-white shadow-lg shadow-indigo-300/40',
                        )}
                    >
                        <p className="whitespace-pre-wrap">{message.body}</p>

                        {/* Edit Button for User Messages */}
                        {isUser && message.index !== undefined && (
                            <button
                                onClick={() =>
                                    onEdit(message.index!, message.body)
                                }
                                className="absolute top-2 -left-10 rounded-full bg-white p-2 text-slate-400 opacity-0 shadow-sm transition-all group-hover:opacity-100 hover:bg-slate-50 hover:text-primary focus:opacity-100"
                                aria-label="Edit answer"
                                title="Edit your answer"
                            >
                                <Pencil className="h-3.5 w-3.5" />
                            </button>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
