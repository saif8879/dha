import { Head, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    ShieldCheck,
    UploadCloud,
    Users,
    X,
} from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import type { ChangeEvent, DragEvent, FormEvent } from 'react';
import Heading from '@/components/heading';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';

type Instance = {
    id: number;
    name: string;
    phone_number: string | null;
    status: string;
};

type ImportResult = {
    created: number;
    updated: number;
    skipped: number;
    processed: number;
    errors: string[];
};

type Props = {
    instances: Instance[];
    importResult: ImportResult | null;
};

const fields = [
    ['phone_number', 'Required', 'International number with country code'],
    ['name', 'Optional', 'Customer display name'],
    ['email', 'Optional', 'Valid email address'],
    ['company', 'Optional', 'Company or business name'],
    ['designation', 'Optional', 'Job title or role'],
    ['preferred_language', 'Optional', 'Language code, such as en or hi'],
    ['consent_status', 'Optional', 'unknown, opted_in, or opted_out'],
    ['tags', 'Optional', 'Separate tags with semicolons'],
] as const;

function formatSize(bytes: number) {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export default function CustomerImportPage({ instances, importResult }: Props) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);
    const form = useForm<{
        file: File | null;
        whatsapp_instance_id: string;
        duplicate_action: 'skip' | 'update';
    }>({
        file: null,
        whatsapp_instance_id: instances[0]?.id.toString() ?? '',
        duplicate_action: 'skip',
    });

    const selectedInstance = useMemo(
        () =>
            instances.find(
                (instance) =>
                    instance.id.toString() === form.data.whatsapp_instance_id,
            ),
        [form.data.whatsapp_instance_id, instances],
    );

    const chooseFile = (file?: File) => {
        if (!file) {
            return;
        }

        form.setData('file', file);
        form.clearErrors('file');
    };

    const onFileChange = (event: ChangeEvent<HTMLInputElement>) => {
        chooseFile(event.target.files?.[0]);
    };

    const onDrop = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault();
        setDragging(false);
        chooseFile(event.dataTransfer.files?.[0]);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/customers/import', {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Import customers" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Import customers"
                        description="Add up to 5,000 contacts from a CSV file and keep customer details, consent, and tags organized."
                    />
                    <Button variant="outline" asChild>
                        <a href="/customers">
                            <ArrowLeft className="h-4 w-4" />
                            Back to customers
                        </a>
                    </Button>
                </div>

                {importResult && (
                    <Alert className="border-emerald-200 bg-emerald-50 text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-100">
                        <CheckCircle2 />
                        <AlertTitle>Import complete</AlertTitle>
                        <AlertDescription>
                            <p>
                                {importResult.created} created,{' '}
                                {importResult.updated} updated, and{' '}
                                {importResult.skipped} skipped from{' '}
                                {importResult.processed} rows.
                            </p>
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                    <form onSubmit={submit} className="space-y-6">
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <UploadCloud className="h-5 w-5 text-primary" />
                                    Upload your CSV
                                </CardTitle>
                                <CardDescription>
                                    Use a UTF-8 CSV with a header row. Maximum
                                    file size is 5 MB.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-5">
                                <input
                                    ref={fileInput}
                                    type="file"
                                    accept=".csv,text/csv"
                                    className="hidden"
                                    onChange={onFileChange}
                                />

                                {form.data.file ? (
                                    <div className="flex items-center gap-4 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 dark:border-emerald-900 dark:bg-emerald-950/20">
                                        <div className="rounded-xl bg-emerald-100 p-3 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-200">
                                            <FileSpreadsheet className="h-7 w-7" />
                                        </div>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate font-medium text-slate-950 dark:text-white">
                                                {form.data.file.name}
                                            </p>
                                            <p className="text-sm text-slate-500">
                                                {formatSize(
                                                    form.data.file.size,
                                                )}
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Remove file"
                                            onClick={() => {
                                                form.setData('file', null);

                                                if (fileInput.current) {
                                                    fileInput.current.value =
                                                        '';
                                                }
                                            }}
                                        >
                                            <X className="h-4 w-4" />
                                        </Button>
                                    </div>
                                ) : (
                                    <div
                                        role="button"
                                        tabIndex={0}
                                        className={cn(
                                            'flex min-h-56 cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-6 text-center transition-colors',
                                            dragging
                                                ? 'border-primary bg-primary/5'
                                                : 'border-slate-300 bg-slate-50/60 hover:border-primary/60 hover:bg-primary/5 dark:border-slate-700 dark:bg-slate-900/40',
                                        )}
                                        onClick={() =>
                                            fileInput.current?.click()
                                        }
                                        onKeyDown={(event) => {
                                            if (
                                                event.key === 'Enter' ||
                                                event.key === ' '
                                            ) {
                                                fileInput.current?.click();
                                            }
                                        }}
                                        onDragEnter={(event) => {
                                            event.preventDefault();
                                            setDragging(true);
                                        }}
                                        onDragOver={(event) =>
                                            event.preventDefault()
                                        }
                                        onDragLeave={() => setDragging(false)}
                                        onDrop={onDrop}
                                    >
                                        <div className="mb-4 rounded-2xl bg-primary/10 p-4 text-primary">
                                            <UploadCloud className="h-8 w-8" />
                                        </div>
                                        <p className="font-medium text-slate-950 dark:text-white">
                                            Drop your CSV here
                                        </p>
                                        <p className="mt-1 text-sm text-slate-500">
                                            or click to browse from your
                                            computer
                                        </p>
                                    </div>
                                )}

                                {form.errors.file && (
                                    <p className="flex items-center gap-2 text-sm font-medium text-destructive">
                                        <AlertCircle className="h-4 w-4" />
                                        {form.errors.file}
                                    </p>
                                )}

                                <div className="grid gap-5 md:grid-cols-2">
                                    <label className="space-y-2 text-sm font-medium">
                                        <span>WhatsApp account</span>
                                        <select
                                            value={
                                                form.data.whatsapp_instance_id
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'whatsapp_instance_id',
                                                    event.target.value,
                                                )
                                            }
                                            className="h-11 w-full rounded-xl border border-input bg-background px-3 text-sm font-medium outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
                                        >
                                            <option value="">
                                                Select an account
                                            </option>
                                            {instances.map((instance) => (
                                                <option
                                                    key={instance.id}
                                                    value={instance.id}
                                                >
                                                    {instance.name}
                                                    {instance.phone_number
                                                        ? ` · ${instance.phone_number}`
                                                        : ''}
                                                </option>
                                            ))}
                                        </select>
                                        {form.errors.whatsapp_instance_id && (
                                            <span className="block text-destructive">
                                                {
                                                    form.errors
                                                        .whatsapp_instance_id
                                                }
                                            </span>
                                        )}
                                    </label>

                                    <label className="space-y-2 text-sm font-medium">
                                        <span>
                                            When a phone number already exists
                                        </span>
                                        <select
                                            value={form.data.duplicate_action}
                                            onChange={(event) =>
                                                form.setData(
                                                    'duplicate_action',
                                                    event.target.value as
                                                        'skip' | 'update',
                                                )
                                            }
                                            className="h-11 w-full rounded-xl border border-input bg-background px-3 text-sm font-medium outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
                                        >
                                            <option value="skip">
                                                Skip the existing customer
                                            </option>
                                            <option value="update">
                                                Update with non-empty CSV fields
                                            </option>
                                        </select>
                                    </label>
                                </div>

                                {!instances.length && (
                                    <Alert>
                                        <AlertCircle />
                                        <AlertTitle>
                                            No WhatsApp account found
                                        </AlertTitle>
                                        <AlertDescription>
                                            Connect a WhatsApp account before
                                            importing customers.
                                        </AlertDescription>
                                    </Alert>
                                )}

                                <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-5">
                                    <p className="text-sm text-slate-500">
                                        {selectedInstance
                                            ? `Contacts will be added to ${selectedInstance.name}.`
                                            : 'Choose where these contacts belong.'}
                                    </p>
                                    <Button
                                        type="submit"
                                        size="lg"
                                        disabled={
                                            form.processing ||
                                            !form.data.file ||
                                            !form.data.whatsapp_instance_id
                                        }
                                    >
                                        <Users className="h-4 w-4" />
                                        {form.processing
                                            ? 'Importing customers…'
                                            : 'Import customers'}
                                    </Button>
                                </div>

                                {form.progress && (
                                    <div className="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div
                                            className="h-full rounded-full bg-primary transition-all"
                                            style={{
                                                width: `${form.progress.percentage}%`,
                                            }}
                                        />
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        {importResult?.errors.length ? (
                            <Card className="border-amber-200 dark:border-amber-900">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-amber-800 dark:text-amber-200">
                                        <AlertCircle className="h-5 w-5" />
                                        Rows needing attention
                                    </CardTitle>
                                    <CardDescription>
                                        Fix these rows in your file and import
                                        it again.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <ul className="space-y-2 text-sm text-slate-700 dark:text-slate-300">
                                        {importResult.errors.map(
                                            (error, index) => (
                                                <li key={`${error}-${index}`}>
                                                    {error}
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                </CardContent>
                            </Card>
                        ) : null}
                    </form>

                    <div className="space-y-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>Start with our template</CardTitle>
                                <CardDescription>
                                    Keep the header names unchanged, then
                                    replace the example row with your customer
                                    data.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <Button
                                    variant="outline"
                                    className="w-full"
                                    asChild
                                >
                                    <a href="/customers/import/template">
                                        <Download className="h-4 w-4" />
                                        Download CSV template
                                    </a>
                                </Button>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Supported columns</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                {fields.map(
                                    ([name, requirement, description]) => (
                                        <div
                                            key={name}
                                            className="border-b pb-3 last:border-0 last:pb-0"
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <code className="text-xs font-medium text-primary">
                                                    {name}
                                                </code>
                                                <span
                                                    className={cn(
                                                        'rounded-full px-2 py-0.5 text-[11px] font-medium',
                                                        requirement ===
                                                            'Required'
                                                            ? 'bg-primary/10 text-primary'
                                                            : 'bg-slate-100 text-slate-500 dark:bg-slate-800',
                                                    )}
                                                >
                                                    {requirement}
                                                </span>
                                            </div>
                                            <p className="mt-1 text-xs leading-5 text-slate-500">
                                                {description}
                                            </p>
                                        </div>
                                    ),
                                )}
                            </CardContent>
                        </Card>

                        <div className="flex gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-950 dark:border-blue-900 dark:bg-blue-950/30 dark:text-blue-100">
                            <ShieldCheck className="mt-0.5 h-5 w-5 shrink-0" />
                            <p>
                                Import only contacts who have agreed to hear
                                from your business. Opted-out customers remain
                                excluded from campaigns.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
