import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    ExternalLink,
    FileSpreadsheet,
    LoaderCircle,
    Play,
    RefreshCw,
    Trash2,
    UserRound,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Account = {
    name: string;
    email?: string | null;
    avatarUrl?: string | null;
    status: string;
    connectedAt: string;
    lastSyncedAt?: string | null;
    lastError?: string | null;
};

type PreviewSheet = {
    sheetId: number;
    name: string;
    headers: string[];
    preview: string[][];
};

type Preview = {
    spreadsheetId: string;
    name: string;
    url: string;
    sheets: PreviewSheet[];
};

type Source = {
    id: number;
    spreadsheetId: string;
    spreadsheetName: string;
    spreadsheetUrl: string;
    sheetId: number;
    sheetName: string;
    mapping: Record<string, number>;
    enabled: boolean;
    status: string;
    leadCount: number;
    lastImportCount: number;
    lastImportedAt?: string | null;
    lastError?: string | null;
};

type Flash = {
    success?: string;
    error?: string;
};

type Mapping = {
    full_name: string;
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    company: string;
    message: string;
};

const mappingFields: Array<{
    key: keyof Mapping;
    label: string;
    aliases: string[];
}> = [
    {
        key: 'full_name',
        label: 'Full name',
        aliases: ['full name', 'name', 'customer name', 'lead name'],
    },
    {
        key: 'first_name',
        label: 'First name',
        aliases: ['first name', 'firstname', 'given name'],
    },
    {
        key: 'last_name',
        label: 'Last name',
        aliases: ['last name', 'lastname', 'surname'],
    },
    {
        key: 'email',
        label: 'Email',
        aliases: ['email', 'email address', 'e-mail'],
    },
    {
        key: 'phone',
        label: 'Phone',
        aliases: [
            'phone',
            'phone number',
            'mobile',
            'mobile number',
            'contact',
        ],
    },
    {
        key: 'company',
        label: 'Company',
        aliases: ['company', 'company name', 'organization', 'organisation'],
    },
    {
        key: 'message',
        label: 'Message / notes',
        aliases: ['message', 'notes', 'requirement', 'comments', 'enquiry'],
    },
];

const emptyMapping = (): Mapping => ({
    full_name: '',
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    company: '',
    message: '',
});

function suggestedMapping(headers: string[]): Mapping {
    const mapping = emptyMapping();
    mappingFields.forEach((field) => {
        const index = headers.findIndex((header) =>
            field.aliases.includes(header.trim().toLowerCase()),
        );

        if (index >= 0) {
            mapping[field.key] = String(index);
        }
    });

    return mapping;
}

export default function GoogleSheets({
    configured,
    missingConfiguration,
    isOwner,
    account,
    preview,
    sources,
    recentFailures,
}: {
    configured: boolean;
    missingConfiguration: string[];
    isOwner: boolean;
    account: Account | null;
    preview: Preview | null;
    sources: Source[];
    recentFailures: Array<{
        eventId: string;
        error?: string | null;
        failedAt?: string | null;
    }>;
}) {
    const { flash } = usePage<{ flash?: Flash }>().props;
    const inspectForm = useForm({ spreadsheet: '' });
    const [selectedSheetId, setSelectedSheetId] = useState(
        preview?.sheets[0]?.sheetId ?? 0,
    );
    const selectedSheet = useMemo(
        () =>
            preview?.sheets.find(
                (sheet) => sheet.sheetId === selectedSheetId,
            ) ?? null,
        [preview, selectedSheetId],
    );
    const [mapping, setMapping] = useState<Mapping>(
        selectedSheet
            ? suggestedMapping(selectedSheet.headers)
            : emptyMapping(),
    );
    const [savingSource, setSavingSource] = useState(false);

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }

        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash]);

    const inspect = (event: FormEvent) => {
        event.preventDefault();
        inspectForm.post('/integrations/google-sheets/inspect', {
            preserveScroll: true,
        });
    };

    const saveSource = () => {
        if (!preview || !selectedSheet) {
            return;
        }

        const cleanedMapping = Object.fromEntries(
            Object.entries(mapping).filter(([, value]) => value !== ''),
        );

        if (Object.keys(cleanedMapping).length === 0) {
            toast.error('Map at least one lead field.');

            return;
        }

        setSavingSource(true);
        router.post(
            '/integrations/google-sheets/sources',
            {
                spreadsheet_id: preview.spreadsheetId,
                sheet_id: selectedSheet.sheetId,
                mapping: cleanedMapping,
            },
            {
                preserveScroll: true,
                onFinish: () => setSavingSource(false),
            },
        );
    };

    const toggleSource = (source: Source) => {
        router.put(
            `/integrations/google-sheets/sources/${source.id}`,
            { enabled: !source.enabled },
            { preserveScroll: true },
        );
    };

    const importNow = (source: Source) => {
        router.post(
            `/integrations/google-sheets/sources/${source.id}/import`,
            {},
            { preserveScroll: true },
        );
    };

    const removeSource = (source: Source) => {
        if (
            window.confirm(
                `Remove ${source.spreadsheetName} — ${source.sheetName}? Existing CRM leads will be kept.`,
            )
        ) {
            router.delete(`/integrations/google-sheets/sources/${source.id}`, {
                preserveScroll: true,
            });
        }
    };

    const disconnect = () => {
        if (
            window.confirm(
                'Disconnect Google Sheets? Existing CRM leads will be kept.',
            )
        ) {
            router.delete('/integrations/google-sheets/account');
        }
    };

    return (
        <>
            <Head title="Google Sheets Leads" />

            <div className="min-h-full bg-gradient-to-b from-emerald-50/70 via-background to-background">
                <div className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                    <Link
                        href="/integrations"
                        className="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-emerald-700"
                    >
                        <ArrowLeft className="size-4" />
                        Back to integrations
                    </Link>

                    <section className="overflow-hidden rounded-[28px] border border-emerald-100 bg-white p-6 shadow-[0_20px_60px_rgba(16,185,129,0.08)] sm:p-8 dark:border-emerald-950 dark:bg-slate-950">
                        <div className="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                            <div className="flex items-start gap-4">
                                <div className="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-600/20">
                                    <FileSpreadsheet className="size-7" />
                                </div>
                                <div>
                                    <p className="text-xs font-bold tracking-[0.16em] text-emerald-600 uppercase">
                                        Lead source
                                    </p>
                                    <h1 className="mt-1 text-2xl font-bold text-slate-950 sm:text-3xl dark:text-white">
                                        Google Sheets
                                    </h1>
                                    <p className="mt-2 max-w-2xl text-sm leading-6 text-slate-600 dark:text-slate-300">
                                        Map spreadsheet columns once. Dhanode
                                        imports new rows as CRM leads and checks
                                        enabled worksheets every minute.
                                    </p>
                                </div>
                            </div>

                            {isOwner && configured && (
                                <Button
                                    asChild
                                    className="rounded-xl bg-emerald-600 hover:bg-emerald-700"
                                >
                                    <a href="/integrations/google-sheets/redirect">
                                        {account
                                            ? 'Reconnect Google'
                                            : 'Connect Google Sheets'}
                                    </a>
                                </Button>
                            )}
                        </div>
                    </section>

                    {!configured && (
                        <Alert className="mt-6 border-amber-200 bg-amber-50 text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100">
                            <AlertCircle className="size-4" />
                            <AlertTitle>
                                Google Sheets is not configured
                            </AlertTitle>
                            <AlertDescription>
                                Add {missingConfiguration.join(', ')} to the
                                application environment.
                            </AlertDescription>
                        </Alert>
                    )}

                    {!isOwner && (
                        <Alert className="mt-6">
                            <UserRound className="size-4" />
                            <AlertTitle>View-only access</AlertTitle>
                            <AlertDescription>
                                Only the workspace owner can connect accounts,
                                map worksheets, or change imports.
                            </AlertDescription>
                        </Alert>
                    )}

                    {account && (
                        <Card className="mt-6 border-slate-200 shadow-sm dark:border-slate-800">
                            <CardContent className="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                                <div className="flex items-center gap-3">
                                    {account.avatarUrl ? (
                                        <img
                                            src={account.avatarUrl}
                                            alt=""
                                            className="size-11 rounded-full object-cover"
                                        />
                                    ) : (
                                        <div className="flex size-11 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                            <UserRound className="size-5" />
                                        </div>
                                    )}
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="font-bold text-slate-950 dark:text-white">
                                                {account.name}
                                            </p>
                                            <Badge className="bg-emerald-100 text-emerald-700 hover:bg-emerald-100">
                                                <CheckCircle2 className="mr-1 size-3" />
                                                Connected
                                            </Badge>
                                        </div>
                                        <p className="text-sm text-slate-500">
                                            {account.email ??
                                                'Google Sheets profile'}
                                        </p>
                                    </div>
                                </div>
                                {isOwner && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={disconnect}
                                        className="rounded-xl text-red-600"
                                    >
                                        Disconnect
                                    </Button>
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {account?.lastError && (
                        <Alert className="mt-6 border-red-200 bg-red-50 text-red-950 dark:border-red-900 dark:bg-red-950/30 dark:text-red-100">
                            <AlertCircle className="size-4" />
                            <AlertTitle>Action required</AlertTitle>
                            <AlertDescription>
                                {account.lastError}
                            </AlertDescription>
                        </Alert>
                    )}

                    {account && isOwner && (
                        <section className="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-950">
                            <h2 className="text-lg font-bold text-slate-950 dark:text-white">
                                Add a spreadsheet
                            </h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Paste a Google Sheets URL that the connected
                                account can open.
                            </p>
                            <form
                                onSubmit={inspect}
                                className="mt-4 flex flex-col gap-3 sm:flex-row"
                            >
                                <div className="flex-1">
                                    <Label
                                        htmlFor="spreadsheet"
                                        className="sr-only"
                                    >
                                        Spreadsheet URL
                                    </Label>
                                    <Input
                                        id="spreadsheet"
                                        value={inspectForm.data.spreadsheet}
                                        onChange={(event) =>
                                            inspectForm.setData(
                                                'spreadsheet',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="https://docs.google.com/spreadsheets/d/..."
                                        className="h-11 rounded-xl"
                                    />
                                    {inspectForm.errors.spreadsheet && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {inspectForm.errors.spreadsheet}
                                        </p>
                                    )}
                                </div>
                                <Button
                                    type="submit"
                                    disabled={inspectForm.processing}
                                    className="h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700"
                                >
                                    {inspectForm.processing ? (
                                        <LoaderCircle className="size-4 animate-spin" />
                                    ) : (
                                        <RefreshCw className="size-4" />
                                    )}
                                    Inspect spreadsheet
                                </Button>
                            </form>
                        </section>
                    )}

                    {preview && selectedSheet && isOwner && (
                        <section className="mt-6 rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm sm:p-6 dark:border-emerald-900 dark:bg-slate-950">
                            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <div>
                                    <p className="text-xs font-bold tracking-wide text-emerald-600 uppercase">
                                        Spreadsheet loaded
                                    </p>
                                    <h2 className="mt-1 text-lg font-bold text-slate-950 dark:text-white">
                                        {preview.name}
                                    </h2>
                                </div>
                                <a
                                    href={preview.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700"
                                >
                                    Open sheet
                                    <ExternalLink className="size-4" />
                                </a>
                            </div>

                            <div className="mt-5 grid gap-5 lg:grid-cols-[0.8fr_1.2fr]">
                                <div>
                                    <Label htmlFor="worksheet">Worksheet</Label>
                                    <select
                                        id="worksheet"
                                        value={selectedSheetId}
                                        onChange={(event) => {
                                            const sheetId = Number(
                                                event.target.value,
                                            );
                                            const sheet = preview.sheets.find(
                                                (item) =>
                                                    item.sheetId === sheetId,
                                            );

                                            setSelectedSheetId(sheetId);
                                            setMapping(
                                                sheet
                                                    ? suggestedMapping(
                                                          sheet.headers,
                                                      )
                                                    : emptyMapping(),
                                            );
                                        }}
                                        className="mt-2 h-11 w-full rounded-xl border border-input bg-background px-3 text-sm"
                                    >
                                        {preview.sheets.map((sheet) => (
                                            <option
                                                key={sheet.sheetId}
                                                value={sheet.sheetId}
                                            >
                                                {sheet.name}
                                            </option>
                                        ))}
                                    </select>

                                    <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                                        {mappingFields.map((field) => (
                                            <div key={field.key}>
                                                <Label
                                                    htmlFor={`map-${field.key}`}
                                                    className="text-xs"
                                                >
                                                    {field.label}
                                                </Label>
                                                <select
                                                    id={`map-${field.key}`}
                                                    value={mapping[field.key]}
                                                    onChange={(event) =>
                                                        setMapping(
                                                            (current) => ({
                                                                ...current,
                                                                [field.key]:
                                                                    event.target
                                                                        .value,
                                                            }),
                                                        )
                                                    }
                                                    className="mt-1 h-10 w-full rounded-lg border border-input bg-background px-3 text-sm"
                                                >
                                                    <option value="">
                                                        Not mapped
                                                    </option>
                                                    {selectedSheet.headers.map(
                                                        (header, index) => (
                                                            <option
                                                                key={`${header}-${index}`}
                                                                value={index}
                                                            >
                                                                {header ||
                                                                    `Column ${index + 1}`}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </div>
                                        ))}
                                    </div>
                                </div>

                                <div className="min-w-0">
                                    <p className="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                        Data preview
                                    </p>
                                    <div className="mt-2 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                                        <table className="min-w-full text-left text-xs">
                                            <thead className="bg-slate-50 dark:bg-slate-900">
                                                <tr>
                                                    {selectedSheet.headers.map(
                                                        (header, index) => (
                                                            <th
                                                                key={`${header}-${index}`}
                                                                className="px-3 py-2 font-bold whitespace-nowrap"
                                                            >
                                                                {header ||
                                                                    `Column ${index + 1}`}
                                                            </th>
                                                        ),
                                                    )}
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {selectedSheet.preview.map(
                                                    (row, rowIndex) => (
                                                        <tr
                                                            key={rowIndex}
                                                            className="border-t border-slate-100 dark:border-slate-800"
                                                        >
                                                            {selectedSheet.headers.map(
                                                                (
                                                                    _,
                                                                    columnIndex,
                                                                ) => (
                                                                    <td
                                                                        key={
                                                                            columnIndex
                                                                        }
                                                                        className="max-w-44 truncate px-3 py-2"
                                                                    >
                                                                        {row[
                                                                            columnIndex
                                                                        ] ?? ''}
                                                                    </td>
                                                                ),
                                                            )}
                                                        </tr>
                                                    ),
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <Button
                                type="button"
                                onClick={saveSource}
                                disabled={savingSource}
                                className="mt-5 rounded-xl bg-emerald-600 hover:bg-emerald-700"
                            >
                                {savingSource && (
                                    <LoaderCircle className="size-4 animate-spin" />
                                )}
                                Save and import leads
                            </Button>
                        </section>
                    )}

                    <section className="mt-8">
                        <div className="flex items-end justify-between gap-4">
                            <div>
                                <h2 className="text-xl font-bold text-slate-950 dark:text-white">
                                    Connected worksheets
                                </h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    {sources.length}{' '}
                                    {sources.length === 1
                                        ? 'worksheet'
                                        : 'worksheets'}{' '}
                                    configured
                                </p>
                            </div>
                        </div>

                        {sources.length > 0 ? (
                            <div className="mt-4 grid gap-4 lg:grid-cols-2">
                                {sources.map((source) => (
                                    <Card
                                        key={source.id}
                                        className="border-slate-200 shadow-sm dark:border-slate-800"
                                    >
                                        <CardContent className="p-5">
                                            <div className="flex items-start justify-between gap-4">
                                                <div className="min-w-0">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <h3 className="truncate font-bold text-slate-950 dark:text-white">
                                                            {
                                                                source.spreadsheetName
                                                            }
                                                        </h3>
                                                        <Badge
                                                            variant="outline"
                                                            className={
                                                                source.enabled
                                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                                    : 'border-slate-200 bg-slate-50 text-slate-600'
                                                            }
                                                        >
                                                            {source.enabled
                                                                ? 'Automatic'
                                                                : 'Paused'}
                                                        </Badge>
                                                    </div>
                                                    <p className="mt-1 text-sm text-slate-500">
                                                        {source.sheetName}
                                                    </p>
                                                </div>
                                                <a
                                                    href={source.spreadsheetUrl}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    aria-label="Open spreadsheet"
                                                    className="text-slate-400 hover:text-emerald-700"
                                                >
                                                    <ExternalLink className="size-4" />
                                                </a>
                                            </div>

                                            <div className="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-900">
                                                <div>
                                                    <p className="text-xs text-slate-500">
                                                        Imported rows
                                                    </p>
                                                    <p className="font-bold">
                                                        {source.leadCount}
                                                    </p>
                                                </div>
                                                <div>
                                                    <p className="text-xs text-slate-500">
                                                        Last run
                                                    </p>
                                                    <p className="truncate text-sm font-semibold">
                                                        {source.lastImportedAt
                                                            ? new Date(
                                                                  source.lastImportedAt,
                                                              ).toLocaleString()
                                                            : 'Not run yet'}
                                                    </p>
                                                </div>
                                            </div>

                                            {source.lastError && (
                                                <p className="mt-3 text-sm text-red-600">
                                                    {source.lastError}
                                                </p>
                                            )}

                                            {isOwner && (
                                                <div className="mt-4 flex flex-wrap gap-2">
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        onClick={() =>
                                                            importNow(source)
                                                        }
                                                        className="rounded-lg bg-emerald-600 hover:bg-emerald-700"
                                                    >
                                                        <Play className="size-3.5" />
                                                        Import now
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            toggleSource(source)
                                                        }
                                                        className="rounded-lg"
                                                    >
                                                        {source.enabled
                                                            ? 'Pause'
                                                            : 'Enable'}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            removeSource(source)
                                                        }
                                                        className="rounded-lg text-red-600"
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                        Remove
                                                    </Button>
                                                </div>
                                            )}
                                        </CardContent>
                                    </Card>
                                ))}
                            </div>
                        ) : (
                            <div className="mt-4 flex min-h-52 flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-white/70 px-5 text-center dark:border-slate-700 dark:bg-slate-950/70">
                                <FileSpreadsheet className="size-9 text-emerald-500" />
                                <h3 className="mt-3 font-bold text-slate-950 dark:text-white">
                                    No worksheets connected
                                </h3>
                                <p className="mt-1 max-w-sm text-sm text-slate-500">
                                    Connect Google and inspect a spreadsheet to
                                    map its lead columns.
                                </p>
                            </div>
                        )}
                    </section>

                    {recentFailures.length > 0 && (
                        <section className="mt-8">
                            <h2 className="text-lg font-bold text-slate-950 dark:text-white">
                                Recent processing failures
                            </h2>
                            <div className="mt-3 space-y-2">
                                {recentFailures.map((failure) => (
                                    <Alert
                                        key={failure.eventId}
                                        className="border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/30"
                                    >
                                        <AlertCircle className="size-4" />
                                        <AlertTitle>
                                            Row could not create a CRM lead
                                        </AlertTitle>
                                        <AlertDescription>
                                            {failure.error ??
                                                'Unknown processing error'}
                                        </AlertDescription>
                                    </Alert>
                                ))}
                            </div>
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}
