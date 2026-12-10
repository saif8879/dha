import { Head, Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    Bot,
    Check,
    Copy,
    Download,
    Grid,
    Heart,
    Home,
    ImagePlus,
    Layers,
    LoaderCircle,
    MoreHorizontal,
    Search,
    Share2,
    ShoppingBag,
    SlidersHorizontal,
    Sparkles,
    Tag,
    UploadCloud,
    WandSparkles,
    X,
    Zap,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';

type LibraryImage = {
    id: number;
    name: string;
    source: 'uploaded' | 'generated';
    url: string;
    mime_type: string;
    size_bytes: number;
    width: number | null;
    height: number | null;
    prompt: string | null;
    enhanced_prompt: string | null;
    ai_provider: string | null;
    ai_model: string | null;
    generation_option: string | null;
    used_training_data: boolean;
    created_at: string;
    ambassador: AmbassadorOption | null;
};

type AmbassadorOption = {
    id: number;
    name: string;
    photo_url: string;
    has_reference_prompt: boolean;
    has_trained_prompt: boolean;
};

type GenerationOption = {
    key: string;
    label: string;
    tier: string;
    description: string;
    provider: string;
    credits: number;
    minimum_plan_level: number;
    available: boolean;
    locked_reason: string | null;
    billing_url: string;
};

type BulkGenerationSettings = {
    min_quantity: number;
    max_quantity: number;
    discount_tiers: Array<{
        min_quantity: number;
        percent: number;
    }>;
};

type Props = {
    images: LibraryImage[];
    hasTrainingData: boolean;
    credits: {
        balance: number;
        generation_cost: number;
    };
    ambassadors: AmbassadorOption[];
    generationOptions: GenerationOption[];
    bulkGeneration: BulkGenerationSettings;
    imageAccess: {
        plan_level: number;
        is_free_account: boolean;
        ambassador_surcharge_percent: number;
    };
    availableMarketplaceMedia?: MarketplaceAsset[];
    ownedMarketplaceMedia?: MarketplaceAsset[];
    canPurchaseMarketplaceMedia?: boolean;
};

type MarketplaceAsset = {
    id: number;
    purchase_id: number | null;
    name: string;
    title: string;
    subtitle?: string | null;
    source: 'marketplace';
    media_type: 'image' | 'video';
    mime_type: string;
    url: string;
    price_credits: number;
    categories: string[];
    is_all_categories: boolean;
    owned: boolean;
    version: number;
};

type ImageResponse = {
    message: string;
    image: LibraryImage;
    credits?: {
        spent: number;
        balance: number;
    };
};

type PromptResponse = {
    message: string;
    prompt: string;
    credits: {
        spent: number;
        balance: number;
    };
};

type BatchResponse = {
    message: string;
    images: LibraryImage[];
    pricing: {
        subtotal_credits: number;
        discount_percent: number;
        discount_credits: number;
        total_credits: number;
    };
    credits: {
        spent: number;
        balance: number;
    };
};

const DHANODE_TAGS = [
    { name: 'All', query: '' },
    { name: 'Ads & Product', query: 'product' },
    { name: 'Brand & Logo', query: 'logo' },
    { name: 'Illustration & 3D', query: '3d' },
    { name: 'Posters & Visuals', query: 'poster' },
    { name: 'Portraits', query: 'portrait' },
    { name: 'Storyboard', query: 'storyboard' },
    { name: 'Wallpaper', query: 'wallpaper' },
];

export default function MediaLibraryPage({
    images: initialImages,
    hasTrainingData,
    credits,
    ambassadors,
    generationOptions,
    bulkGeneration,
    imageAccess,
    availableMarketplaceMedia: initialAvailableMarketplaceMedia = [],
    ownedMarketplaceMedia: initialOwnedMarketplaceMedia = [],
    canPurchaseMarketplaceMedia = true,
}: Props) {
    const availableGenerationOptions = generationOptions.filter(
        (option) => option.available,
    );
    const canGenerate = availableGenerationOptions.length > 0;
    const [images, setImages] = useState<LibraryImage[]>(initialImages);
    const [prompt, setPrompt] = useState('');
    const [ambassadorId, setAmbassadorId] = useState<number | null>(null);
    const [generationOption, setGenerationOption] = useState(
        availableGenerationOptions[0]?.key ?? 'nano_banana',
    );
    const [aspectRatio, setAspectRatio] = useState<
        'square' | 'landscape' | 'portrait'
    >('square');
    const [ambassadorPromptMode, setAmbassadorPromptMode] = useState<
        'reference' | 'trained'
    >('reference');
    const [uploadName, setUploadName] = useState('');
    const [uploadFile, setUploadFile] = useState<File | null>(null);
    const [busy, setBusy] = useState<
        'upload' | 'prompt' | 'batch' | 'generate' | null
    >(null);
    const [creditBalance, setCreditBalance] = useState(credits.balance);
    const [availableMarketplaceMedia, setAvailableMarketplaceMedia] = useState(
        initialAvailableMarketplaceMedia,
    );
    const [ownedMarketplaceMedia, setOwnedMarketplaceMedia] = useState(
        initialOwnedMarketplaceMedia,
    );
    const [purchaseBusy, setPurchaseBusy] = useState<number | null>(null);
    const fileRef = useRef<HTMLInputElement>(null);
    const promptRef = useRef<HTMLTextAreaElement>(null);
    const promptFlowLockedRef = useRef(false);

    // Modern MeiGen UI States
    const [searchQuery, setSearchQuery] = useState('');
    const [selectedCategory, setSelectedCategory] = useState('All');
    const [selectedSource, setSelectedSource] = useState<
        'all' | 'generated' | 'uploaded' | 'marketplace'
    >('all');
    const [selectedModelFilter, setSelectedModelFilter] = useState('all');
    const [sortBy, setSortBy] = useState<'newest' | 'oldest' | 'name'>(
        'newest',
    );
    const [isGeneratorOpen, setIsGeneratorOpen] = useState(false);
    const [isUploaderOpen, setIsUploaderOpen] = useState(false);
    const [detailImage, setDetailImage] = useState<LibraryImage | null>(null);

    function openImagePreview(image: LibraryImage) {
        setDetailImage(image);
    }

    function handleUseAsPrompt(image: LibraryImage) {
        setPrompt(image.prompt || image.name);
        setIsGeneratorOpen(true);
        setDetailImage(null);
        toast.info('Prompt loaded into generator.');
    }

    function handleUseAsRef(image: LibraryImage) {
        if (image.prompt) {
            setPrompt(image.prompt);
        }

        if (image.ambassador) {
            setAmbassadorId(image.ambassador.id);
        }

        setIsGeneratorOpen(true);
        setDetailImage(null);
        toast.info('Image reference loaded.');
    }

    async function showGenerationSuccess(
        imageCount: number,
        creditsSpent?: number,
    ) {
        const isSingleImage = imageCount === 1;

        await Swal.fire({
            icon: 'success',
            title: isSingleImage
                ? 'Image Generated Successfully!'
                : `${imageCount} Images Generated Successfully!`,
            text: `${isSingleImage ? 'Your image has' : 'Your images have'} been saved to the gallery.${creditsSpent !== undefined ? ` ${creditsSpent} credits spent.` : ''}`,
            confirmButtonText: 'View in Gallery',
            confirmButtonColor: '#7c3aed',
            allowOutsideClick: false,
            allowEscapeKey: false,
        });
    }

    async function upload(event: FormEvent) {
        event.preventDefault();

        if (!uploadFile) {
            return toast.error('Choose an image to upload.');
        }

        const form = new FormData();
        form.append('image', uploadFile);
        form.append('name', uploadName);
        setBusy('upload');

        try {
            const response = await apiFetch<ImageResponse>(
                '/api/media-library',
                { method: 'POST', body: form },
            );
            setImages((current) => [response.image, ...current]);
            setUploadFile(null);
            setUploadName('');
            setIsUploaderOpen(false);

            if (fileRef.current) {
                fileRef.current.value = '';
            }

            toast.success(response.message);
        } catch (error) {
            toast.error(readError(error));
        } finally {
            setBusy(null);
        }
    }

    async function generate(event: FormEvent) {
        event.preventDefault();

        if (!hasEnoughCredits) {
            return toast.error(
                `Image generation requires ${generationCost} credits. Your balance is ${creditBalance}. Add credits before generating.`,
            );
        }

        if (prompt.trim().length < 10) {
            return toast.error('Describe the image in at least 10 characters.');
        }

        setBusy('generate');

        try {
            const response = await generationApiFetch<ImageResponse>(
                '/api/media-library/generate',
                {
                    method: 'POST',
                    body: JSON.stringify({
                        prompt: prompt.trim(),
                        ambassador_id: ambassadorId,
                        generation_option: generationOption,
                        ambassador_prompt_mode: ambassadorPromptMode,
                        aspect_ratio: aspectRatio,
                    }),
                },
            );
            setImages((current) => [response.image, ...current]);

            if (response.credits) {
                setCreditBalance(response.credits.balance);
            }

            await showGenerationSuccess(1, response.credits?.spent);
            setPrompt('');
            setIsGeneratorOpen(false);
        } catch (error) {
            toast.error(readError(error));
        } finally {
            setBusy(null);
        }
    }

    async function generatePrompt() {
        if (!hasTrainingData) {
            toast.error(
                'Complete AI training to 100% before using auto prompt.',
            );

            return;
        }

        if (!hasEnoughCredits) {
            toast.error(
                `Auto prompt requires ${generationCost} credits. Your balance is ${creditBalance}. Add credits before generating.`,
            );

            return;
        }

        promptFlowLockedRef.current = true;
        setIsGeneratorOpen(true);

        const sheetOverlay = document.querySelector<HTMLElement>(
            '[data-slot="sheet-overlay"][data-state="open"]',
        );
        const previousOverlayPointerEvents =
            sheetOverlay?.style.pointerEvents ?? '';
        const previousOverlayZIndex = sheetOverlay?.style.zIndex ?? '';

        const confirmation = await Swal.fire({
            title: 'Generate Auto Prompt?',
            icon: 'question',
            html: `
                    <div style="margin: 8px auto 0; max-width: 390px; text-align: left;">
                        <p style="margin: 0 0 14px; color: #475569; font-size: 14px; line-height: 1.55;">
                            AI will turn your image brief and training data into a detailed prompt using <strong>${selectedGenerationOption.label}</strong>.
                        </p>
                        <div style="border-radius: 12px; background: #f5f3ff; padding: 13px 14px; font-size: 14px;">
                            <div style="display: flex; justify-content: space-between; gap: 16px;">
                                <span>Credit deduction</span>
                                <strong style="color: #6d28d9;">${generationCost === 0 ? 'Free' : `${generationCost} credits`}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; gap: 16px; margin-top: 8px;">
                                <span>Current balance</span>
                                <strong>${creditBalance} credits</strong>
                            </div>
                        </div>
                        <p style="margin: 10px 0 0; color: #64748b; font-size: 12px; line-height: 1.45;">
                            Credits are deducted only when the auto prompt is generated successfully. The generator panel will remain open until the task finishes.
                        </p>
                    </div>
                `,
            showCancelButton: true,
            confirmButtonText: 'Yes, generate prompt',
            cancelButtonText: 'No, keep editing',
            confirmButtonColor: '#7c3aed',
            focusCancel: true,
            allowOutsideClick: false,
            customClass: {
                container: 'auto-prompt-confirmation-layer',
            },
            didOpen: () => {
                if (sheetOverlay) {
                    sheetOverlay.style.pointerEvents = 'none';
                    sheetOverlay.style.zIndex = '40';
                }

                const alertContainer = Swal.getContainer();

                if (alertContainer) {
                    alertContainer.style.zIndex = '10000';
                    alertContainer.style.pointerEvents = 'auto';
                }
            },
            willClose: () => {
                if (sheetOverlay) {
                    sheetOverlay.style.pointerEvents =
                        previousOverlayPointerEvents;
                    sheetOverlay.style.zIndex = previousOverlayZIndex;
                }
            },
        });

        if (!confirmation.isConfirmed) {
            promptFlowLockedRef.current = false;
            setIsGeneratorOpen(true);

            return;
        }

        setBusy('prompt');

        try {
            const response = await generationApiFetch<PromptResponse>(
                '/api/media-library/generate-prompt',
                {
                    method: 'POST',
                    body: JSON.stringify({
                        prompt: prompt.trim() || null,
                        generation_option: generationOption,
                        ambassador_id: ambassadorId,
                        ambassador_prompt_mode: ambassadorPromptMode,
                        aspect_ratio: aspectRatio,
                    }),
                },
            );
            const generatedPrompt = response.prompt?.trim();

            if (!generatedPrompt) {
                throw new Error(
                    'AI returned an empty prompt. Please click Auto Prompt again.',
                );
            }

            setPrompt(generatedPrompt);
            setCreditBalance(response.credits.balance);
            setIsGeneratorOpen(true);
            window.requestAnimationFrame(() => {
                promptRef.current?.focus();
                promptRef.current?.setSelectionRange(
                    generatedPrompt.length,
                    generatedPrompt.length,
                );
            });
            toast.success(
                `${response.message} The prompt is ready in Image Prompt Brief. ${response.credits.spent} credits spent.`,
            );
        } catch (error) {
            toast.error(readError(error));
        } finally {
            setBusy(null);
            promptFlowLockedRef.current = false;
            setIsGeneratorOpen(true);
        }
    }

    const selectedGenerationOption = generationOptions.find(
        (option) => option.key === generationOption,
    ) ??
        availableGenerationOptions[0] ?? {
            key: 'nano_banana',
            label: 'Lite',
            tier: 'lite',
            description: '',
            provider: 'gemini',
            credits: credits.generation_cost,
            minimum_plan_level: 0,
            available: true,
            locked_reason: null,
            billing_url: '/billing/plans',
        };
    const ambassadorSurcharge =
        ambassadorId !== null && imageAccess.is_free_account
            ? imageAccess.ambassador_surcharge_percent
            : 0;
    const generationCost = Math.ceil(
        selectedGenerationOption.credits * (1 + ambassadorSurcharge / 100),
    );
    const hasEnoughCredits =
        selectedGenerationOption.available &&
        generationCost > 0 &&
        creditBalance >= generationCost;

    function batchGenerationCost(quantity: number): number {
        const tier = [...bulkGeneration.discount_tiers]
            .sort((left, right) => right.min_quantity - left.min_quantity)
            .find((item) => quantity >= item.min_quantity);
        const subtotal = selectedGenerationOption.credits * quantity;
        const discountedTotal = Math.ceil(
            subtotal * (1 - (tier?.percent ?? 0) / 100),
        );

        return Math.ceil(discountedTotal * (1 + ambassadorSurcharge / 100));
    }

    function handleGeneratorOpenChange(open: boolean) {
        if (!open && (promptFlowLockedRef.current || busy === 'prompt')) {
            return;
        }

        setIsGeneratorOpen(open);
    }

    async function autoGenerateImages() {
        if (!hasEnoughCredits) {
            toast.error(
                `Image generation requires at least ${generationCost} credits. Your balance is ${creditBalance}. Add credits before generating.`,
            );

            return;
        }

        if (prompt.trim().length < 10) {
            toast.error('Describe the images in at least 10 characters.');

            return;
        }

        const quantities = Array.from(
            {
                length:
                    bulkGeneration.max_quantity -
                    bulkGeneration.min_quantity +
                    1,
            },
            (_, index) => bulkGeneration.min_quantity + index,
        );
        const result = await Swal.fire<number>({
            title: 'Auto Image Generation',
            icon: 'question',
            html: `
                <div style="margin: 8px auto 12px; max-width: 390px; text-align: left;">
                    <label for="auto-image-quantity" style="display: block; margin-bottom: 6px; font-size: 14px; font-weight: 600;">Number of images</label>
                    <select id="auto-image-quantity" class="swal2-select" style="display: block; width: 100%; margin: 0;">
                        ${quantities.map((quantity) => `<option value="${quantity}">${quantity} ${quantity === 1 ? 'image' : 'images'}</option>`).join('')}
                    </select>
                    <div style="margin-top: 16px; border-radius: 10px; background: #f5f3ff; padding: 12px; font-size: 14px;">
                        <div style="display: flex; justify-content: space-between;"><span>Model</span><strong>${selectedGenerationOption.label}</strong></div>
                        <div style="display: flex; justify-content: space-between; margin-top: 6px;"><span>Subtotal</span><strong id="auto-image-subtotal"></strong></div>
                        <div style="display: flex; justify-content: space-between; margin-top: 6px; color: #15803d;"><span id="auto-image-discount-label"></span><strong id="auto-image-discount"></strong></div>
                        <div style="display: flex; justify-content: space-between; margin-top: 10px; border-top: 1px solid #ddd6fe; padding-top: 10px; font-size: 16px;"><span>Total required</span><strong id="auto-image-total"></strong></div>
                    </div>
                    <p style="margin: 10px 0 0; color: #64748b; font-size: 12px;">The temporary bulk discount is calculated before you confirm.</p>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Generate images',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#7c3aed',
            focusCancel: true,
            didOpen: () => {
                const quantitySelect = document.getElementById(
                    'auto-image-quantity',
                ) as HTMLSelectElement | null;
                const updateQuote = () => {
                    const quantity = Number(
                        quantitySelect?.value ?? bulkGeneration.min_quantity,
                    );
                    const tier = [...bulkGeneration.discount_tiers]
                        .sort(
                            (left, right) =>
                                right.min_quantity - left.min_quantity,
                        )
                        .find((item) => quantity >= item.min_quantity);
                    const discountPercent = tier?.percent ?? 0;
                    const subtotal =
                        selectedGenerationOption.credits * quantity;
                    const discountedTotal = Math.ceil(
                        subtotal * (1 - discountPercent / 100),
                    );
                    const total = batchGenerationCost(quantity);
                    const discount = subtotal - discountedTotal;

                    setDialogText('auto-image-subtotal', `${subtotal} credits`);
                    setDialogText(
                        'auto-image-discount-label',
                        `Bulk discount (${discountPercent}%)`,
                    );
                    setDialogText(
                        'auto-image-discount',
                        `−${discount} credits`,
                    );
                    setDialogText('auto-image-total', `${total} credits`);
                };

                quantitySelect?.addEventListener('change', updateQuote);
                updateQuote();
            },
            preConfirm: () => {
                const quantity = Number(
                    (
                        document.getElementById(
                            'auto-image-quantity',
                        ) as HTMLSelectElement | null
                    )?.value,
                );

                const total = batchGenerationCost(quantity);

                if (total > creditBalance) {
                    Swal.showValidationMessage(
                        `This batch requires ${total} credits. Your balance is ${creditBalance}.`,
                    );

                    return false;
                }

                return quantity;
            },
        });

        if (!result.isConfirmed || !result.value) {
            return;
        }

        setBusy('batch');

        try {
            const response = await generationApiFetch<BatchResponse>(
                '/api/media-library/generate-batch',
                {
                    method: 'POST',
                    body: JSON.stringify({
                        prompt: prompt.trim(),
                        ambassador_id: ambassadorId,
                        generation_option: generationOption,
                        ambassador_prompt_mode: ambassadorPromptMode,
                        aspect_ratio: aspectRatio,
                        quantity: result.value,
                    }),
                },
            );
            setImages((current) => [...response.images, ...current]);
            setCreditBalance(response.credits.balance);
            await showGenerationSuccess(
                response.images.length,
                response.credits.spent,
            );
            setPrompt('');
            setIsGeneratorOpen(false);
        } catch (error) {
            toast.error(readError(error));
        } finally {
            setBusy(null);
        }
    }

    async function purchaseMarketplaceMedia(item: MarketplaceAsset) {
        if (purchaseBusy !== null) {
            return;
        }

        setPurchaseBusy(item.id);

        try {
            const response = await apiFetch<{
                message: string;
                purchase: MarketplaceAsset;
                credits?: { spent: number; balance: number };
            }>(`/api/media-library/marketplace/${item.id}/purchase`, {
                method: 'POST',
            });

            setAvailableMarketplaceMedia((curr) =>
                curr.filter((i) => i.id !== item.id),
            );
            setOwnedMarketplaceMedia((curr) => [response.purchase, ...curr]);

            if (response.credits) {
                setCreditBalance(response.credits.balance);
            }

            toast.success(response.message);
        } catch (err) {
            toast.error(readError(err));
        } finally {
            setPurchaseBusy(null);
        }
    }

    function copyToClipboard(text: string) {
        navigator.clipboard.writeText(text);
        toast.success('Prompt copied to clipboard!');
    }

    // Filtering & Sorting Logic
    const filteredImages = images
        .filter((image) => {
            // Source Filter
            if (
                selectedSource === 'generated' &&
                image.source !== 'generated'
            ) {
                return false;
            }

            if (selectedSource === 'uploaded' && image.source !== 'uploaded') {
                return false;
            }

            // Model Filter
            if (selectedModelFilter !== 'all') {
                if (image.generation_option !== selectedModelFilter) {
                    return false;
                }
            }

            // Category tag filter
            if (selectedCategory !== 'All') {
                const tagObj = DHANODE_TAGS.find(
                    (t) => t.name === selectedCategory,
                );

                if (tagObj && tagObj.query) {
                    const q = tagObj.query.toLowerCase();
                    const inName = image.name.toLowerCase().includes(q);
                    const inPrompt =
                        image.prompt?.toLowerCase().includes(q) ?? false;

                    if (!inName && !inPrompt) {
                        return false;
                    }
                }
            }

            // Search query filter
            if (searchQuery.trim()) {
                const q = searchQuery.toLowerCase();
                const inName = image.name.toLowerCase().includes(q);
                const inPrompt =
                    image.prompt?.toLowerCase().includes(q) ?? false;
                const inModel =
                    image.ai_model?.toLowerCase().includes(q) ?? false;
                const inAmbassador =
                    image.ambassador?.name.toLowerCase().includes(q) ?? false;

                return inName || inPrompt || inModel || inAmbassador;
            }

            return true;
        })
        .sort((a, b) => {
            if (sortBy === 'oldest') {
                return (
                    new Date(a.created_at).getTime() -
                    new Date(b.created_at).getTime()
                );
            }

            if (sortBy === 'name') {
                return a.name.localeCompare(b.name);
            }

            // default newest
            return (
                new Date(b.created_at).getTime() -
                new Date(a.created_at).getTime()
            );
        });

    const detailHasDims = detailImage?.width && detailImage?.height;
    const detailIsLandscape =
        detailHasDims && detailImage.width! > detailImage.height!;
    const detailIsPortrait =
        detailHasDims && detailImage.height! > detailImage.width!;
    const detailAspectRatio = detailHasDims
        ? `${detailImage.width} / ${detailImage.height}`
        : undefined;
    const detailRatioLabel = detailHasDims
        ? detailIsLandscape
            ? `${detailImage.width}×${detailImage.height} · Landscape 3:2`
            : detailIsPortrait
              ? `${detailImage.width}×${detailImage.height} · Vertical 2:3`
              : `${detailImage.width}×${detailImage.height} · Square 1:1`
        : null;

    const detailPromptText =
        detailImage?.prompt ||
        (detailImage
            ? `Create a premium visual poster for ${detailImage.name}, refined into a flagship consumer-electronics style.`
            : '');
    const detailAuthorName = detailImage?.ambassador?.name ?? 'Loriel.AI';
    const detailAuthorHandle = `@${detailAuthorName
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '')}`;
    const relatedImages = detailImage
        ? images.filter((image) => image.id !== detailImage.id).slice(0, 4)
        : [];

    return (
        <>
            <Head title="Dhanode Gallery" />
            <div className="min-h-screen bg-[#f4f5fa] p-0 font-sans text-slate-900 sm:p-4 lg:p-6 dark:bg-[#0b0e17] dark:text-slate-100">
                {/* Main Dhanode Outer Frame */}
                <div className="mx-auto flex min-h-screen max-w-[1720px] flex-col overflow-hidden border-slate-200/80 bg-white shadow-none sm:min-h-[calc(100vh-2rem)] sm:rounded-3xl sm:border sm:shadow-2xl lg:min-h-[calc(100vh-3rem)] lg:flex-row dark:border-slate-800/80 dark:bg-slate-950">
                    {/* Dhanode Left Navigation & Filter Sidebar */}
                    <aside className="flex max-h-[46dvh] w-full shrink-0 flex-col justify-between overflow-y-auto border-b border-slate-200/80 bg-slate-50/70 p-3 sm:max-h-[40dvh] sm:p-5 lg:max-h-none lg:w-64 lg:overflow-visible lg:border-r lg:border-b-0 xl:w-72 dark:border-slate-800/80 dark:bg-slate-900/50">
                        <div className="space-y-4 sm:space-y-6">
                            {/* Brand Header */}
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-3">
                                    <div className="flex size-9 shrink-0 items-center justify-center rounded-2xl bg-slate-900 p-1.5 shadow-md ring-1 shadow-violet-500/10 ring-white/10 sm:size-10 dark:bg-slate-800">
                                        <img
                                            src="/images/dhanode_mark.png"
                                            alt="Dhanode Logo"
                                            className="h-full w-full object-contain"
                                        />
                                    </div>
                                    <div className="min-w-0">
                                        <h1 className="flex flex-wrap items-center gap-1.5 font-sans text-base leading-tight font-bold tracking-tight sm:text-lg">
                                            Dhanode{' '}
                                            <span className="rounded-full bg-violet-100 px-2 py-0.5 font-sans text-xs font-extrabold tracking-widest text-violet-600 uppercase not-italic dark:bg-violet-950/80 dark:text-violet-400">
                                                Gallery
                                            </span>
                                        </h1>
                                        <p className="truncate text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                            Creative Asset Studio
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {/* Credits & Quick Actions Card */}
                            <div className="space-y-3 rounded-2xl border border-violet-200/60 bg-gradient-to-br from-violet-600/10 via-purple-600/5 to-indigo-600/10 p-3 sm:p-4 dark:border-violet-800/40 dark:from-violet-950/40 dark:to-purple-950/30">
                                <div className="flex items-center justify-between">
                                    <span className="flex items-center gap-1.5 text-xs font-semibold text-violet-950 dark:text-violet-200">
                                        <Zap className="size-3.5 fill-violet-600 text-violet-600 dark:text-violet-400" />{' '}
                                        Wallet Credits
                                    </span>
                                    <Badge className="border-0 bg-violet-600 px-2.5 text-xs font-bold text-white shadow-sm hover:bg-violet-700">
                                        {creditBalance.toLocaleString()}
                                    </Badge>
                                </div>
                                <div className="grid grid-cols-2 gap-2 pt-1">
                                    <Button
                                        onClick={() => setIsGeneratorOpen(true)}
                                        size="sm"
                                        className="h-9 rounded-xl bg-gradient-to-r from-violet-600 to-purple-600 text-xs font-semibold text-white shadow-md shadow-violet-500/20 hover:from-violet-700 hover:to-purple-700"
                                    >
                                        <Bot className="mr-1 size-3.5" />{' '}
                                        Generate
                                    </Button>
                                    <Button
                                        onClick={() => setIsUploaderOpen(true)}
                                        size="sm"
                                        variant="outline"
                                        className="h-9 rounded-xl border-slate-300 text-xs font-semibold hover:bg-white dark:border-slate-700 dark:hover:bg-slate-800"
                                    >
                                        <UploadCloud className="mr-1 size-3.5" />{' '}
                                        Upload
                                    </Button>
                                </div>
                            </div>

                            {/* Main Sidebar Links */}
                            <div className="space-y-1">
                                <p className="px-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase dark:text-slate-500">
                                    Navigation
                                </p>
                                {[
                                    {
                                        name: 'All Visuals',
                                        icon: Grid,
                                        source: 'all',
                                        count: images.length,
                                    },
                                    {
                                        name: 'Generated',
                                        icon: Sparkles,
                                        source: 'generated',
                                        count: images.filter(
                                            (i) => i.source === 'generated',
                                        ).length,
                                    },
                                    {
                                        name: 'Uploaded Media',
                                        icon: ImagePlus,
                                        source: 'uploaded',
                                        count: images.filter(
                                            (i) => i.source === 'uploaded',
                                        ).length,
                                    },
                                    {
                                        name: 'Marketplace',
                                        icon: ShoppingBag,
                                        source: 'marketplace',
                                        count:
                                            availableMarketplaceMedia.length +
                                            ownedMarketplaceMedia.length,
                                    },
                                ].map((item) => {
                                    const Icon = item.icon;
                                    const active =
                                        selectedSource === item.source;

                                    return (
                                        <button
                                            key={item.name}
                                            onClick={() =>
                                                setSelectedSource(
                                                    item.source as any,
                                                )
                                            }
                                            className={`flex w-full items-center justify-between rounded-xl px-3 py-2 text-xs font-medium transition-all sm:py-2.5 ${
                                                active
                                                    ? 'bg-violet-600 font-semibold text-white shadow-md shadow-violet-500/20'
                                                    : 'text-slate-600 hover:bg-slate-200/60 dark:text-slate-300 dark:hover:bg-slate-800/60'
                                            }`}
                                        >
                                            <div className="flex items-center gap-2.5">
                                                <Icon className="size-4" />
                                                <span>{item.name}</span>
                                            </div>
                                            <span
                                                className={`rounded-full px-2 py-0.5 text-[10px] font-bold ${
                                                    active
                                                        ? 'bg-white/20 text-white'
                                                        : 'bg-slate-200 text-slate-500 dark:bg-slate-800'
                                                }`}
                                            >
                                                {item.count}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>

                            {/* Category Tags (Dhanode Sidebar Style) */}
                            <div className="space-y-2 pt-1 sm:pt-2">
                                <div className="flex items-center justify-between px-3">
                                    <p className="flex items-center gap-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase dark:text-slate-500">
                                        <Tag className="size-3" /> # Categories
                                    </p>
                                    {selectedCategory !== 'All' && (
                                        <button
                                            onClick={() =>
                                                setSelectedCategory('All')
                                            }
                                            className="text-[10px] font-semibold text-violet-600 hover:underline dark:text-violet-400"
                                        >
                                            Clear
                                        </button>
                                    )}
                                </div>
                                <div className="flex scrollbar-thin gap-2 overflow-x-auto pb-1 lg:block lg:max-h-56 lg:space-y-0.5 lg:overflow-y-auto lg:pr-1">
                                    {DHANODE_TAGS.map((tag) => {
                                        const isSelected =
                                            selectedCategory === tag.name;

                                        return (
                                            <button
                                                key={tag.name}
                                                onClick={() =>
                                                    setSelectedCategory(
                                                        tag.name,
                                                    )
                                                }
                                                className={`flex shrink-0 items-center justify-between gap-2 rounded-lg px-3 py-1.5 text-left text-xs whitespace-nowrap transition-colors lg:w-full lg:shrink ${
                                                    isSelected
                                                        ? 'bg-violet-100 font-semibold text-violet-700 dark:bg-violet-950/80 dark:text-violet-300'
                                                        : 'text-slate-600 hover:bg-slate-200/50 dark:text-slate-400 dark:hover:bg-slate-800/40'
                                                }`}
                                            >
                                                <span>{tag.name}</span>
                                                {isSelected && (
                                                    <Check className="size-3 text-violet-600" />
                                                )}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>

                        {/* Sidebar Footer Info */}
                        <div className="mt-4 space-y-3 border-t border-slate-200/60 pt-4 sm:pt-6 dark:border-slate-800/60">
                            <div className="flex items-center justify-between text-xs">
                                <span className="font-medium text-slate-500 dark:text-slate-400">
                                    AI Training
                                </span>
                                <Badge
                                    variant={
                                        hasTrainingData
                                            ? 'default'
                                            : 'secondary'
                                    }
                                    className="px-2 text-[10px]"
                                >
                                    {hasTrainingData
                                        ? '100% Ready'
                                        : 'Incomplete'}
                                </Badge>
                            </div>
                            {hasTrainingData && (
                                <Button
                                    onClick={() => void autoGenerateImages()}
                                    disabled={
                                        busy !== null || !hasEnoughCredits
                                    }
                                    variant="outline"
                                    size="sm"
                                    className="w-full rounded-xl border-violet-200 text-xs font-semibold text-violet-700 hover:bg-violet-50 dark:border-violet-800 dark:text-violet-300 dark:hover:bg-violet-950/50"
                                >
                                    <WandSparkles className="mr-1.5 size-3.5 text-violet-600" />
                                    Auto Batch Creation
                                </Button>
                            )}
                            <div className="rounded-xl bg-slate-100 p-2.5 text-center text-[11px] text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                                Dhanode Model Tiers •{' '}
                                <span className="font-semibold text-slate-700 dark:text-slate-200">
                                    {availableGenerationOptions.length}{' '}
                                    available
                                    {' · '}
                                    {generationOptions.length} total
                                </span>
                            </div>
                        </div>
                    </aside>

                    {/* Main MeiGen Content Area */}
                    <main className="relative flex min-w-0 flex-1 flex-col bg-white dark:bg-slate-950">
                        {/* MeiGen Top Header & Filters Bar */}
                        <header className="sticky top-0 z-30 space-y-3 border-b border-slate-200/80 bg-white/90 p-3 backdrop-blur-md sm:space-y-4 sm:p-6 dark:border-slate-800/80 dark:bg-slate-950/90">
                            <div className="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                                {/* Search Bar */}
                                <div className="relative w-full flex-1 md:max-w-lg">
                                    <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                                    <Input
                                        value={searchQuery}
                                        onChange={(e) =>
                                            setSearchQuery(e.target.value)
                                        }
                                        placeholder="Search images..."
                                        className="h-11 rounded-2xl border-slate-200 bg-slate-100/80 pr-10 pl-10 text-sm transition-all focus:bg-white sm:placeholder:text-sm dark:border-slate-800 dark:bg-slate-900/80 dark:focus:bg-slate-950"
                                    />
                                    {searchQuery && (
                                        <button
                                            onClick={() => setSearchQuery('')}
                                            className="absolute top-1/2 right-3.5 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                                        >
                                            <X className="size-4" />
                                        </button>
                                    )}
                                </div>

                                {/* Action Buttons & Sort Dropdowns */}
                                <div className="flex w-full flex-col gap-2 min-[420px]:flex-row md:w-auto md:flex-wrap md:items-center">
                                    {/* Sort dropdown */}
                                    <div className="flex w-full items-center gap-1.5 overflow-x-auto rounded-xl border border-slate-200 bg-slate-100 p-1 min-[420px]:w-auto dark:border-slate-800 dark:bg-slate-900">
                                        {[
                                            { id: 'newest', label: 'Newest' },
                                            { id: 'oldest', label: 'Oldest' },
                                            { id: 'name', label: 'Name' },
                                        ].map((item) => (
                                            <button
                                                key={item.id}
                                                onClick={() =>
                                                    setSortBy(item.id as any)
                                                }
                                                className={`flex-1 rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition-all min-[420px]:flex-none ${
                                                    sortBy === item.id
                                                        ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                                                        : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'
                                                }`}
                                            >
                                                {item.label}
                                            </button>
                                        ))}
                                    </div>

                                    {/* Primary CTA Buttons */}
                                    <Button
                                        onClick={() => setIsGeneratorOpen(true)}
                                        className="h-10 w-full rounded-xl bg-violet-600 px-4 text-xs font-semibold text-white shadow-md shadow-violet-500/20 hover:bg-violet-700 min-[420px]:w-auto"
                                    >
                                        <Sparkles className="mr-1.5 size-3.5" />{' '}
                                        Generator
                                    </Button>
                                </div>
                            </div>

                            {/* MeiGen Model Filter Chips */}
                            <div className="no-scrollbar flex items-center gap-2 overflow-x-auto pt-1 pb-1">
                                <span className="mr-1 flex shrink-0 items-center gap-1 text-xs font-bold tracking-wider text-slate-400 uppercase">
                                    <SlidersHorizontal className="size-3" />{' '}
                                    Filter:
                                </span>
                                <button
                                    onClick={() =>
                                        setSelectedModelFilter('all')
                                    }
                                    className={`shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-all ${
                                        selectedModelFilter === 'all'
                                            ? 'bg-slate-900 text-white shadow-sm dark:bg-slate-100 dark:text-slate-900'
                                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800'
                                    }`}
                                >
                                    All Models
                                </button>

                                {generationOptions.map((opt) => {
                                    const isSelected =
                                        selectedModelFilter === opt.key;

                                    return (
                                        <button
                                            key={opt.key}
                                            onClick={() => {
                                                const nextFilter = isSelected
                                                    ? 'all'
                                                    : opt.key;

                                                setSelectedModelFilter(
                                                    nextFilter,
                                                );

                                                if (nextFilter !== 'all') {
                                                    if (opt.available) {
                                                        setGenerationOption(
                                                            nextFilter,
                                                        );
                                                    }
                                                }
                                            }}
                                            className={`flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-all ${
                                                isSelected
                                                    ? 'bg-violet-600 text-white shadow-md shadow-violet-500/20'
                                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800'
                                            }`}
                                        >
                                            <Zap className="size-3 fill-current" />
                                            <span>{opt.label}</span>
                                            <span className="text-[10px] opacity-70">
                                                ({opt.credits}c)
                                            </span>
                                            {!opt.available && (
                                                <span className="text-[10px] opacity-70">
                                                    Locked
                                                </span>
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        </header>

                        {/* MeiGen Gallery Grid View Area */}
                        <div className="flex-1 overflow-y-auto p-3 pb-24 sm:p-6 sm:pb-28">
                            {selectedSource === 'marketplace' ? (
                                <div className="space-y-6">
                                    <div>
                                        <h3 className="mb-3 flex items-center gap-2 text-lg font-bold">
                                            <ShoppingBag className="size-5 text-indigo-600" />{' '}
                                            Available Marketplace Assets
                                        </h3>
                                        {availableMarketplaceMedia.length ===
                                        0 ? (
                                            <p className="text-sm text-slate-500">
                                                No marketplace assets available.
                                            </p>
                                        ) : (
                                            <div className="grid gap-3 min-[520px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                                                {availableMarketplaceMedia.map(
                                                    (asset) => (
                                                        <MarketplaceAssetCard
                                                            key={asset.id}
                                                            asset={asset}
                                                            action={
                                                                <Button
                                                                    size="sm"
                                                                    className="w-full bg-indigo-600 hover:bg-indigo-700"
                                                                    disabled={
                                                                        !canPurchaseMarketplaceMedia ||
                                                                        purchaseBusy ===
                                                                            asset.id
                                                                    }
                                                                    onClick={() =>
                                                                        void purchaseMarketplaceMedia(
                                                                            asset,
                                                                        )
                                                                    }
                                                                >
                                                                    {purchaseBusy ===
                                                                    asset.id ? (
                                                                        <LoaderCircle className="size-4 animate-spin" />
                                                                    ) : (
                                                                        `Get for ${asset.price_credits === 0 ? 'Free' : `${asset.price_credits} credits`}`
                                                                    )}
                                                                </Button>
                                                            }
                                                        />
                                                    ),
                                                )}
                                            </div>
                                        )}
                                    </div>

                                    {ownedMarketplaceMedia.length > 0 && (
                                        <div className="border-t border-slate-200 pt-4 dark:border-slate-800">
                                            <h3 className="mb-3 text-lg font-bold">
                                                Owned Marketplace Assets
                                            </h3>
                                            <div className="grid gap-3 min-[520px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                                                {ownedMarketplaceMedia.map(
                                                    (asset) => (
                                                        <MarketplaceAssetCard
                                                            key={asset.id}
                                                            asset={asset}
                                                            action={
                                                                <Button
                                                                    asChild
                                                                    size="sm"
                                                                    variant="outline"
                                                                    className="w-full"
                                                                >
                                                                    <a
                                                                        href={
                                                                            asset.url
                                                                        }
                                                                        download
                                                                        target="_blank"
                                                                        rel="noreferrer"
                                                                    >
                                                                        <Download className="mr-1.5 size-4" />{' '}
                                                                        Download
                                                                    </a>
                                                                </Button>
                                                            }
                                                        />
                                                    ),
                                                )}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            ) : filteredImages.length === 0 ? (
                                <div className="flex min-h-[320px] flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50/50 p-5 text-center sm:min-h-[400px] sm:rounded-3xl sm:p-8 dark:border-slate-800 dark:bg-slate-900/30">
                                    <div className="mb-4 flex size-16 items-center justify-center rounded-full bg-violet-100 text-violet-600 dark:bg-violet-950/80">
                                        <ImagePlus className="size-8" />
                                    </div>
                                    <h3 className="mb-1 text-lg font-bold text-slate-800 dark:text-slate-200">
                                        No Visuals Found
                                    </h3>
                                    <p className="mb-6 max-w-sm text-sm text-slate-500">
                                        {searchQuery ||
                                        selectedCategory !== 'All' ||
                                        selectedSource !== 'all'
                                            ? 'No images match your active filters or search terms. Try resetting search.'
                                            : 'Your media library is currently empty. Generate your first visual or upload an image!'}
                                    </p>
                                    <div className="flex gap-3">
                                        {searchQuery ||
                                        selectedCategory !== 'All' ||
                                        selectedSource !== 'all' ? (
                                            <Button
                                                onClick={() => {
                                                    setSearchQuery('');
                                                    setSelectedCategory('All');
                                                    setSelectedSource('all');
                                                    setSelectedModelFilter(
                                                        'all',
                                                    );
                                                }}
                                                variant="outline"
                                                className="rounded-xl"
                                            >
                                                Reset Filters
                                            </Button>
                                        ) : (
                                            <Button
                                                onClick={() =>
                                                    setIsGeneratorOpen(true)
                                                }
                                                className="rounded-xl bg-violet-600 text-white shadow-lg shadow-violet-500/20 hover:bg-violet-700"
                                            >
                                                <Sparkles className="mr-2 size-4" />{' '}
                                                Create Visual
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ) : (
                                /*  Pinterest / Dribbble Hero Masonry Grid */
                                <div className="columns-1 gap-3 sm:columns-2 sm:gap-5 lg:columns-3 xl:columns-4">
                                    {filteredImages.map((image) => {
                                        return (
                                            <div
                                                key={image.id}
                                                className="group relative mb-3 cursor-pointer break-inside-avoid overflow-hidden rounded-xl border border-slate-200/80 bg-slate-950 shadow-md transition-all duration-300 hover:-translate-y-1 hover:shadow-2xl sm:mb-5 sm:rounded-2xl dark:border-slate-800/80"
                                                onClick={() =>
                                                    openImagePreview(image)
                                                }
                                            >
                                                {/* Hero Native Image - Smooth Scale on Hover */}
                                                <img
                                                    src={image.url}
                                                    alt={image.name}
                                                    loading="lazy"
                                                    onError={(e) => {
                                                        (
                                                            e.target as HTMLImageElement
                                                        ).src =
                                                            'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="800" height="1000" viewBox="0 0 800 1000"><rect width="800" height="1000" fill="%230f172a" /><circle cx="400" cy="500" r="280" fill="%237c3aed" opacity="0.35" /></svg>';
                                                    }}
                                                    className="block h-auto w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]"
                                                />
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </div>

                        {/* MeiGen Floating Bottom Navigation Dock */}
                        <div className="fixed right-3 bottom-3 left-3 z-40 sm:right-auto sm:bottom-6 sm:left-1/2 sm:-translate-x-1/2">
                            <div className="mx-auto flex max-w-full items-center justify-center gap-2 overflow-x-auto rounded-2xl border border-slate-200/80 bg-white/85 p-2 px-2 shadow-2xl backdrop-blur-xl sm:rounded-full sm:px-4 dark:border-slate-800/80 dark:bg-slate-900/85">
                                <button
                                    onClick={() => setSelectedSource('all')}
                                    className={`rounded-full p-2.5 transition-all ${
                                        selectedSource === 'all'
                                            ? 'bg-violet-600 text-white shadow-md shadow-violet-500/25'
                                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                                    }`}
                                    title="All Media Library"
                                >
                                    <Home className="size-4" />
                                </button>

                                <button
                                    onClick={() => setIsGeneratorOpen(true)}
                                    className="flex shrink-0 items-center gap-1.5 rounded-full bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 px-3 py-2 text-xs font-bold text-white shadow-lg shadow-violet-500/30 transition-transform hover:from-violet-500 hover:to-purple-500 active:scale-95 sm:px-4"
                                >
                                    <Sparkles className="size-4" />
                                    <span className="hidden min-[380px]:inline">
                                        Generator
                                    </span>
                                </button>

                                <button
                                    onClick={() => setIsUploaderOpen(true)}
                                    className="rounded-full p-2.5 text-slate-600 transition-all hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                    title="Upload Image"
                                >
                                    <UploadCloud className="size-4" />
                                </button>

                                {hasTrainingData && (
                                    <button
                                        onClick={() =>
                                            void autoGenerateImages()
                                        }
                                        className="rounded-full p-2.5 text-violet-600 transition-all hover:bg-violet-50 dark:text-violet-400 dark:hover:bg-violet-950"
                                        title="Auto Image Generation"
                                    >
                                        <WandSparkles className="size-4" />
                                    </button>
                                )}
                            </div>
                        </div>
                    </main>
                </div>
            </div>

            {/* AI Generator Sheet / Drawer Modal */}
            <Sheet
                open={isGeneratorOpen}
                onOpenChange={handleGeneratorOpenChange}
            >
                <SheetContent
                    side="right"
                    className={`w-full overflow-y-auto bg-white p-4 sm:max-w-md sm:p-6 dark:bg-slate-950 ${
                        busy === 'prompt'
                            ? '[&_[data-slot=sheet-close]]:pointer-events-none [&_[data-slot=sheet-close]]:opacity-35'
                            : ''
                    }`}
                    onEscapeKeyDown={(event) => {
                        if (promptFlowLockedRef.current || busy === 'prompt') {
                            event.preventDefault();
                        }
                    }}
                    onInteractOutside={(event) => {
                        if (promptFlowLockedRef.current || busy === 'prompt') {
                            event.preventDefault();
                        }
                    }}
                >
                    <SheetHeader className="border-b border-slate-200 p-0 pb-4 dark:border-slate-800">
                        <SheetTitle className="flex items-center gap-2 text-lg font-bold">
                            <Sparkles className="size-5 text-violet-600" /> AI
                            Image Generator
                        </SheetTitle>
                        <SheetDescription>
                            Create studio-grade brand assets using AI model
                            prompts.
                        </SheetDescription>
                    </SheetHeader>

                    <form
                        className="space-y-4 pt-4 sm:space-y-5"
                        onSubmit={generate}
                    >
                        {/* Prompt Input */}
                        <div className="space-y-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <Label
                                    htmlFor="drawer-prompt"
                                    className="text-xs font-semibold tracking-wider uppercase"
                                >
                                    Image Prompt Brief
                                </Label>
                                <Badge
                                    variant={
                                        hasTrainingData
                                            ? 'default'
                                            : 'secondary'
                                    }
                                    className="text-[10px]"
                                >
                                    {hasTrainingData
                                        ? '100% Trained'
                                        : 'Training Pending'}
                                </Badge>
                            </div>
                            <Textarea
                                ref={promptRef}
                                id="drawer-prompt"
                                rows={6}
                                maxLength={2000}
                                value={prompt}
                                onChange={(e) => setPrompt(e.target.value)}
                                placeholder="Describe the image you want to generate in detail..."
                                className="rounded-2xl border-slate-200 text-sm focus:border-violet-600 dark:border-slate-800"
                            />
                            <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                <span>{prompt.length}/2,000 chars</span>
                                {hasTrainingData && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="h-7 border-violet-200 px-2.5 text-xs font-semibold text-violet-600 hover:bg-violet-50 dark:border-violet-800"
                                        disabled={busy !== null}
                                        onClick={() => void generatePrompt()}
                                    >
                                        {busy === 'prompt' ? (
                                            <LoaderCircle className="mr-1 size-3 animate-spin" />
                                        ) : (
                                            <Bot className="mr-1 size-3" />
                                        )}
                                        Auto Prompt
                                    </Button>
                                )}
                            </div>
                            {hasTrainingData && (
                                <p className="text-[11px] text-slate-500">
                                    Auto Prompt deducts{' '}
                                    <span className="font-semibold text-violet-600 dark:text-violet-400">
                                        {generationCost === 0
                                            ? 'no credits'
                                            : `${generationCost} credits`}
                                    </span>{' '}
                                    only after successful completion.
                                </p>
                            )}
                            {busy === 'prompt' && (
                                <div
                                    role="status"
                                    className="flex items-center gap-2 rounded-xl border border-violet-200 bg-violet-50 px-3 py-2 text-xs font-medium text-violet-700 dark:border-violet-800 dark:bg-violet-950/50 dark:text-violet-300"
                                >
                                    <LoaderCircle className="size-3.5 animate-spin" />
                                    Generating your auto prompt. This panel will
                                    stay open until it is ready.
                                </div>
                            )}
                        </div>

                        {/* Model Selector */}
                        <div className="space-y-2">
                            <Label
                                htmlFor="drawer-model"
                                className="text-xs font-semibold tracking-wider uppercase"
                            >
                                Select Image Model
                            </Label>
                            <select
                                id="drawer-model"
                                value={generationOption}
                                onChange={(e) =>
                                    setGenerationOption(e.target.value)
                                }
                                className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium focus:ring-2 focus:ring-violet-600 dark:border-slate-800 dark:bg-slate-900"
                            >
                                {generationOptions.map((opt) => (
                                    <option
                                        key={opt.key}
                                        value={opt.key}
                                        disabled={!opt.available}
                                    >
                                        {opt.label} • {opt.provider} (
                                        {opt.credits === 0
                                            ? 'Free'
                                            : `${opt.credits} credits`}
                                        )
                                        {!opt.available
                                            ? ' • Upgrade required'
                                            : ''}
                                    </option>
                                ))}
                            </select>
                            <p className="text-xs text-slate-500">
                                {selectedGenerationOption.description}
                            </p>
                            {generationOptions.some(
                                (option) => !option.available,
                            ) && (
                                <p className="text-xs text-amber-700 dark:text-amber-300">
                                    Pro and Ultra are visible but require their
                                    eligible plan.{' '}
                                    <Link
                                        href="/billing/plans"
                                        className="font-bold underline underline-offset-2"
                                    >
                                        View plans
                                    </Link>
                                </p>
                            )}
                        </div>

                        {/* Output Size */}
                        <div className="space-y-2">
                            <Label
                                htmlFor="drawer-aspect-ratio"
                                className="text-xs font-semibold tracking-wider uppercase"
                            >
                                Image Size & Format
                            </Label>
                            <select
                                id="drawer-aspect-ratio"
                                value={aspectRatio}
                                onChange={(event) =>
                                    setAspectRatio(
                                        event.target.value as
                                            'square' | 'landscape' | 'portrait',
                                    )
                                }
                                className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium focus:ring-2 focus:ring-violet-600 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <option value="square">
                                    Square · 1:1 · 1024 × 1024
                                </option>
                                <option value="landscape">
                                    Landscape · 3:2 · 1536 × 1024
                                </option>
                                <option value="portrait">
                                    Vertical · 2:3 · 1024 × 1536
                                </option>
                            </select>
                            <div className="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-950">
                                <div
                                    className={`shrink-0 rounded-md border-2 border-violet-500 bg-gradient-to-br from-violet-100 to-blue-100 dark:from-violet-950 dark:to-blue-950 ${
                                        aspectRatio === 'landscape'
                                            ? 'h-10 w-16'
                                            : aspectRatio === 'portrait'
                                              ? 'h-16 w-10'
                                              : 'size-12'
                                    }`}
                                />
                                <div className="min-w-0">
                                    <p className="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                        {aspectRatio === 'landscape'
                                            ? 'Wide marketing creative'
                                            : aspectRatio === 'portrait'
                                              ? 'Mobile-first vertical creative'
                                              : 'Social feed square creative'}
                                    </p>
                                    <p className="text-[11px] text-slate-500">
                                        Subject, marketing copy and CTA will be
                                        composed for this format.
                                    </p>
                                </div>
                            </div>
                        </div>
                        {/* Brand Ambassador Option */}
                        <div className="space-y-2">
                            <Label
                                htmlFor="drawer-ambassador"
                                className="text-xs font-semibold tracking-wider uppercase"
                            >
                                Brand Ambassador (Optional)
                            </Label>
                            <select
                                id="drawer-ambassador"
                                value={ambassadorId ?? ''}
                                onChange={(e) => {
                                    setAmbassadorId(
                                        e.target.value
                                            ? Number(e.target.value)
                                            : null,
                                    );
                                    setAmbassadorPromptMode('reference');
                                }}
                                className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium dark:border-slate-800 dark:bg-slate-900"
                            >
                                <option value="">No Ambassador</option>
                                {ambassadors.map((amb) => (
                                    <option key={amb.id} value={amb.id}>
                                        {amb.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        {ambassadorId !== null && (
                            <div className="space-y-2">
                                <Label
                                    htmlFor="drawer-mode"
                                    className="text-xs font-semibold tracking-wider uppercase"
                                >
                                    Ambassador Mode
                                </Label>
                                <select
                                    id="drawer-mode"
                                    value={ambassadorPromptMode}
                                    onChange={(e) =>
                                        setAmbassadorPromptMode(
                                            e.target.value as any,
                                        )
                                    }
                                    className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <option value="reference">
                                        Match reference closely
                                    </option>
                                    <option
                                        value="trained"
                                        disabled={!hasTrainingData}
                                    >
                                        AI-trained variation{' '}
                                        {!hasTrainingData
                                            ? '(Requires 100% training)'
                                            : ''}
                                    </option>
                                </select>
                            </div>
                        )}

                        {/* Cost & Submit */}
                        <div className="space-y-3 rounded-2xl bg-slate-100 p-3 sm:p-4 dark:bg-slate-900">
                            <div className="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold">
                                <span className="text-slate-600 dark:text-slate-400">
                                    Total Generation Cost
                                </span>
                                <Badge
                                    variant="outline"
                                    className="border-violet-200 bg-violet-50 font-bold text-violet-700 dark:bg-violet-950 dark:text-violet-300"
                                >
                                    {generationCost === 0
                                        ? 'Free'
                                        : `${generationCost} Credits`}
                                </Badge>
                            </div>
                            {!hasEnoughCredits && (
                                <div
                                    role="alert"
                                    className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
                                >
                                    <p className="font-semibold">
                                        Insufficient credits
                                    </p>
                                    <p className="mt-1 leading-5">
                                        This generation requires{' '}
                                        {generationCost} credits. Your balance
                                        is {creditBalance}.
                                    </p>
                                    <Link
                                        href="/credits"
                                        className="mt-2 inline-flex font-bold text-violet-700 underline underline-offset-2 dark:text-violet-300"
                                    >
                                        Add credits
                                    </Link>
                                </div>
                            )}
                            <Button
                                disabled={
                                    busy !== null ||
                                    !canGenerate ||
                                    !hasEnoughCredits
                                }
                                className="h-11 w-full rounded-xl bg-violet-600 font-bold text-white shadow-lg shadow-violet-500/25 hover:bg-violet-700"
                            >
                                {busy === 'generate' ? (
                                    <LoaderCircle className="mr-2 size-4 animate-spin" />
                                ) : (
                                    <Sparkles className="mr-2 size-4" />
                                )}
                                Generate & Save Visual
                            </Button>
                        </div>
                    </form>
                </SheetContent>
            </Sheet>

            {/* Upload Media Drawer Modal */}
            <Sheet open={isUploaderOpen} onOpenChange={setIsUploaderOpen}>
                <SheetContent
                    side="right"
                    className="w-full overflow-y-auto bg-white p-4 sm:max-w-md sm:p-6 dark:bg-slate-950"
                >
                    <SheetHeader className="border-b border-slate-200 p-0 pb-4 dark:border-slate-800">
                        <SheetTitle className="flex items-center gap-2 text-lg font-bold">
                            <UploadCloud className="size-5 text-blue-600" />{' '}
                            Upload Image Asset
                        </SheetTitle>
                        <SheetDescription>
                            Upload high resolution JPG, PNG, or WebP up to 15
                            MB.
                        </SheetDescription>
                    </SheetHeader>

                    <form className="space-y-5 pt-4" onSubmit={upload}>
                        <div className="space-y-2">
                            <Label
                                htmlFor="upload-name-input"
                                className="text-xs font-semibold tracking-wider uppercase"
                            >
                                Asset Name (Optional)
                            </Label>
                            <Input
                                id="upload-name-input"
                                value={uploadName}
                                onChange={(e) => setUploadName(e.target.value)}
                                placeholder="Summer Campaign Banner"
                                className="h-11 rounded-xl"
                            />
                        </div>

                        <div className="space-y-2">
                            <Label
                                htmlFor="upload-file-input"
                                className="text-xs font-semibold tracking-wider uppercase"
                            >
                                Image File
                            </Label>
                            <Input
                                ref={fileRef}
                                id="upload-file-input"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={(e) =>
                                    setUploadFile(e.target.files?.[0] ?? null)
                                }
                                className="h-11 cursor-pointer rounded-xl"
                            />
                        </div>

                        <Button
                            disabled={busy !== null}
                            className="h-11 w-full rounded-xl bg-blue-600 font-bold text-white shadow-lg shadow-blue-500/25 hover:bg-blue-700"
                        >
                            {busy === 'upload' ? (
                                <LoaderCircle className="mr-2 size-4 animate-spin" />
                            ) : (
                                <ImagePlus className="mr-2 size-4" />
                            )}
                            Upload to Library
                        </Button>
                    </form>
                </SheetContent>
            </Sheet>

            {/* Midjourney/Pinterest Style Image Detail Modal (Matching Reference Screenshot 3) */}
            <Dialog
                open={detailImage !== null}
                onOpenChange={(open) => !open && setDetailImage(null)}
            >
                {detailImage && (
                    <DialogContent className="!block max-h-[96dvh] !w-[calc(100vw-1rem)] !max-w-none touch-pan-y overflow-y-auto overscroll-contain rounded-2xl border border-white/10 bg-white p-0 shadow-2xl backdrop-blur-2xl [-webkit-overflow-scrolling:touch] sm:h-[92vh] sm:!w-[96vw] sm:!max-w-[96vw] sm:rounded-3xl lg:!w-[94vw] lg:!max-w-[94vw] lg:overflow-hidden xl:!w-[92vw] xl:!max-w-[92vw] [&_[data-slot=dialog-close]]:hidden">
                        <div className="flex min-h-full w-full touch-pan-y flex-col bg-white lg:h-full lg:flex-row lg:overflow-hidden">
                            <div className="relative flex min-h-[48dvh] flex-1 touch-pan-y items-center justify-center overflow-hidden bg-[#f3f4f6] p-4 sm:p-8 lg:min-h-full lg:p-12">
                                <div className="absolute top-3 right-3 z-30 flex max-w-[calc(100%-1.5rem)] items-center gap-2 sm:top-5 sm:right-6">
                                    {detailRatioLabel && (
                                        <Badge className="hidden rounded-full border-white/10 bg-black/70 px-3 py-1 font-mono text-[10px] text-white/90 backdrop-blur-md min-[420px]:inline-flex">
                                            {detailRatioLabel}
                                        </Badge>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() =>
                                            copyToClipboard(detailImage.url)
                                        }
                                        className="flex size-9 shrink-0 items-center justify-center rounded-full bg-black/65 text-white ring-1 ring-white/10 backdrop-blur-md transition-colors hover:bg-black/85 sm:size-10"
                                        title="Options"
                                    >
                                        <MoreHorizontal className="size-4" />
                                    </button>
                                    <a
                                        href={detailImage.url}
                                        download
                                        target="_blank"
                                        rel="noreferrer"
                                        className="flex size-9 shrink-0 items-center justify-center rounded-full bg-black/65 text-white ring-1 ring-white/10 backdrop-blur-md transition-colors hover:bg-black/85 sm:size-10"
                                        title="Download Image"
                                    >
                                        <Download className="size-4" />
                                    </a>
                                    <button
                                        type="button"
                                        onClick={() => setDetailImage(null)}
                                        className="flex shrink-0 items-center gap-1.5 rounded-full bg-black/70 px-2.5 py-2 text-xs font-semibold text-white ring-1 ring-white/10 backdrop-blur-md transition-colors hover:bg-black/90 sm:px-3.5"
                                        title="Close"
                                    >
                                        <span className="font-mono text-[10px] text-slate-400">
                                            esc
                                        </span>
                                        <X className="size-4" />
                                    </button>
                                </div>

                                <img
                                    src={detailImage.url}
                                    alt={detailImage.name}
                                    style={{
                                        aspectRatio: detailAspectRatio,
                                    }}
                                    className="max-h-[44dvh] max-w-full touch-pan-y rounded-2xl object-contain shadow-[0_28px_70px_rgba(15,23,42,0.18)] select-none sm:max-h-[70vh] lg:max-h-[78vh]"
                                />
                            </div>

                            <aside className="flex w-full shrink-0 flex-col overflow-visible border-t border-slate-100 bg-white text-slate-950 lg:h-full lg:w-[440px] lg:overflow-y-auto lg:border-t-0 lg:border-l xl:w-[520px]">
                                <div className="space-y-6 p-5 sm:p-7">
                                    <div className="flex items-start justify-between gap-4">
                                        <div className="flex min-w-0 items-center gap-3">
                                            <div className="flex size-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-tr from-violet-600 to-indigo-600 text-lg font-bold text-white shadow-lg shadow-violet-500/25">
                                                {detailAuthorName[0] ?? 'L'}
                                            </div>
                                            <div className="min-w-0">
                                                <h3 className="flex items-center gap-1 truncate text-base font-bold text-slate-950 sm:text-lg">
                                                    {detailAuthorName}
                                                    <ArrowUpRight className="size-3.5 shrink-0 text-slate-400" />
                                                </h3>
                                                <p className="truncate text-xs font-semibold text-slate-400">
                                                    {detailAuthorHandle}
                                                </p>
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge
                                                variant="secondary"
                                                className="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600"
                                            >
                                                + other
                                            </Badge>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setDetailImage(null)
                                                }
                                                className="flex size-8 shrink-0 items-center justify-center rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-900"
                                                title="Close"
                                            >
                                                <X className="size-4" />
                                            </button>
                                        </div>
                                    </div>

                                    <div className="flex items-center justify-between gap-3 border-y border-slate-100 py-3">
                                        <div className="flex items-center gap-4">
                                            <button
                                                type="button"
                                                className="flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-red-500"
                                            >
                                                <Heart className="size-4 fill-red-500 text-red-500" />
                                                <span>5</span>
                                            </button>
                                            <button
                                                type="button"
                                                className="text-slate-500 hover:text-slate-900"
                                                title="Share"
                                                onClick={() =>
                                                    copyToClipboard(
                                                        detailImage.url,
                                                    )
                                                }
                                            >
                                                <Share2 className="size-4" />
                                            </button>
                                        </div>
                                        <Button
                                            onClick={() =>
                                                copyToClipboard(
                                                    detailPromptText,
                                                )
                                            }
                                            variant="secondary"
                                            size="sm"
                                            className="h-10 rounded-full bg-slate-100 px-4 text-xs font-bold text-slate-900 shadow-sm hover:bg-slate-200"
                                        >
                                            <Copy className="mr-2 size-4" />
                                            Copy Prompt
                                        </Button>
                                    </div>

                                    <div className="space-y-3">
                                        <p className="text-[11px] font-extrabold tracking-wider text-slate-400 uppercase">
                                            Prompt
                                        </p>
                                        <p className="text-sm leading-relaxed font-medium break-words text-slate-900 sm:text-base">
                                            {detailPromptText}
                                        </p>
                                    </div>

                                    <div className="space-y-3">
                                        <h4 className="text-sm font-bold text-slate-950">
                                            More like this
                                        </h4>
                                        <div className="grid grid-cols-2 gap-3">
                                            {relatedImages.map(
                                                (relatedImage) => (
                                                    <button
                                                        key={relatedImage.id}
                                                        type="button"
                                                        onClick={() =>
                                                            openImagePreview(
                                                                relatedImage,
                                                            )
                                                        }
                                                        className="group aspect-[1.22] overflow-hidden rounded-xl bg-slate-100 text-left ring-1 ring-slate-200 transition-transform hover:-translate-y-0.5"
                                                    >
                                                        <img
                                                            src={
                                                                relatedImage.url
                                                            }
                                                            alt={
                                                                relatedImage.name
                                                            }
                                                            className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                                        />
                                                    </button>
                                                ),
                                            )}
                                        </div>
                                    </div>
                                </div>

                                <div className="sticky bottom-0 z-10 grid grid-cols-2 gap-3 border-t border-slate-100 bg-white/95 p-4 backdrop-blur sm:p-5">
                                    <Button
                                        onClick={() =>
                                            handleUseAsPrompt(detailImage)
                                        }
                                        className="h-12 rounded-xl bg-slate-950 text-sm font-bold text-white shadow-lg shadow-slate-900/15 hover:bg-slate-800"
                                    >
                                        <Sparkles className="mr-2 size-4" />
                                        Use as Prompt
                                    </Button>
                                    <Button
                                        onClick={() =>
                                            handleUseAsRef(detailImage)
                                        }
                                        className="h-12 rounded-xl bg-slate-950 text-sm font-bold text-white shadow-lg shadow-slate-900/15 hover:bg-slate-800"
                                    >
                                        <Layers className="mr-2 size-4" />
                                        Use as Ref
                                    </Button>
                                </div>
                            </aside>
                        </div>
                    </DialogContent>
                )}
            </Dialog>
        </>
    );
}

function MarketplaceAssetCard({
    asset,
    action,
}: {
    asset: MarketplaceAsset;
    action: React.ReactNode;
}) {
    return (
        <Card className="overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800">
            <div className="aspect-video bg-slate-100 dark:bg-slate-900">
                {asset.media_type === 'video' ? (
                    <video
                        src={asset.url}
                        controls
                        preload="metadata"
                        className="h-full w-full object-cover"
                    />
                ) : (
                    <img
                        src={asset.url}
                        alt={asset.title}
                        className="h-full w-full object-cover"
                    />
                )}
            </div>
            <CardContent className="space-y-3 pt-4">
                <div className="flex items-start justify-between gap-2">
                    <div className="min-w-0">
                        <p className="truncate font-semibold">{asset.title}</p>
                        {asset.subtitle && (
                            <p className="line-clamp-2 text-xs text-muted-foreground">
                                {asset.subtitle}
                            </p>
                        )}
                    </div>
                    <Badge variant="secondary">{asset.media_type}</Badge>
                </div>
                <div className="flex flex-wrap gap-1">
                    {asset.is_all_categories ? (
                        <Badge variant="outline">All categories</Badge>
                    ) : (
                        asset.categories.map((category) => (
                            <Badge key={category} variant="outline">
                                {category}
                            </Badge>
                        ))
                    )}
                </div>
                <p className="text-sm font-medium text-indigo-600">
                    {asset.owned
                        ? `Owned · version ${asset.version}`
                        : asset.price_credits === 0
                          ? 'Free'
                          : `${asset.price_credits} credits`}
                </p>
                {action}
            </CardContent>
        </Card>
    );
}

function setDialogText(id: string, value: string) {
    const element = document.getElementById(id);

    if (element) {
        element.textContent = value;
    }
}

const IMAGE_GENERATION_REQUEST_TIMEOUT_MS = 130_000;
const IMAGE_GENERATION_POLL_INTERVAL_MS = 2_000;
const IMAGE_GENERATION_MAX_POLLS = 300;

type GenerationJobAccepted = {
    job_id: string;
    status: 'queued' | 'processing';
    status_url: string;
};

type GenerationJobStatus<T> = {
    job_id: string;
    status: 'queued' | 'processing' | 'completed' | 'failed';
    result?: T;
    message?: string;
};

async function generationApiFetch<T>(
    input: RequestInfo,
    init: RequestInit,
): Promise<T> {
    const controller = new AbortController();
    const timeout = window.setTimeout(
        () => controller.abort(),
        IMAGE_GENERATION_REQUEST_TIMEOUT_MS,
    );

    try {
        const response = await apiFetch<T | GenerationJobAccepted>(input, {
            ...init,
            signal: controller.signal,
        });

        if (!isGenerationJobAccepted(response)) {
            return response;
        }

        window.clearTimeout(timeout);

        for (let attempt = 0; attempt < IMAGE_GENERATION_MAX_POLLS; attempt++) {
            await wait(IMAGE_GENERATION_POLL_INTERVAL_MS);
            const status = await apiFetch<GenerationJobStatus<T>>(
                response.status_url,
                { method: 'GET' },
            );

            if (status.status === 'completed' && status.result) {
                return status.result;
            }

            if (status.status === 'failed') {
                throw new Error(
                    status.message ??
                        'Image generation failed. Please try again.',
                );
            }
        }

        throw new Error(
            'Image generation is still processing. You can check your library shortly.',
        );
    } catch (error) {
        if (controller.signal.aborted) {
            throw new Error(
                'Image generation timed out. The button is enabled again; please retry after checking your library.',
            );
        }

        throw error;
    } finally {
        window.clearTimeout(timeout);
    }
}
function isGenerationJobAccepted(
    response: unknown,
): response is GenerationJobAccepted {
    return (
        typeof response === 'object' &&
        response !== null &&
        'job_id' in response &&
        'status_url' in response
    );
}

function wait(milliseconds: number): Promise<void> {
    return new Promise((resolve) => window.setTimeout(resolve, milliseconds));
}
function readError(error: unknown): string {
    if (!(error instanceof Error)) {
        return 'The request failed.';
    }

    try {
        const payload = JSON.parse(error.message) as {
            message?: string;
            errors?: Record<string, string[]>;
        };

        return (
            Object.values(payload.errors ?? {})[0]?.[0] ??
            payload.message ??
            'The request failed.'
        );
    } catch {
        return error.message;
    }
}
