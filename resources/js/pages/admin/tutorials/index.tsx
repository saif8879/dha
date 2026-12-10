import { Head, router, useForm } from '@inertiajs/react';
import { BookOpen, ExternalLink, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Tutorial = {
    id: number;
    name: string;
    route_name: string | null;
    url: string;
};

type TutorialForm = {
    route_name: string;
    url: string;
};

type Props = {
    tutorials: Tutorial[];
    pageOptions: Array<{ route_name: string; label: string }>;
};

const emptyForm: TutorialForm = {
    route_name: '',
    url: '',
};

export default function AdminTutorialsPage({ tutorials, pageOptions }: Props) {
    const [editingTutorial, setEditingTutorial] = useState<Tutorial | null>(
        null,
    );
    const createForm = useForm<TutorialForm>(emptyForm);
    const editForm = useForm<TutorialForm>(emptyForm);

    const createTutorial = (event: FormEvent) => {
        event.preventDefault();
        createForm.post('/admin/tutorials', {
            preserveScroll: true,
            onSuccess: () => createForm.reset(),
        });
    };

    const openEditDialog = (tutorial: Tutorial) => {
        editForm.setData({
            route_name: tutorial.route_name ?? '',
            url: tutorial.url,
        });
        editForm.clearErrors();
        setEditingTutorial(tutorial);
    };

    const updateTutorial = (event: FormEvent) => {
        event.preventDefault();

        if (!editingTutorial) {
            return;
        }

        editForm.put(`/admin/tutorials/${editingTutorial.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditingTutorial(null),
        });
    };

    const deleteTutorial = (tutorial: Tutorial) => {
        if (
            confirm(
                `Are you sure you want to delete the tutorial for "${tutorial.name}"?`,
            )
        ) {
            router.delete(`/admin/tutorials/${tutorial.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head title="Tutorials" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Tutorial management"
                    description="Assign one helpful link to each application page. The link appears beside that page's title."
                />

                <div className="grid gap-6 xl:grid-cols-[360px_1fr]">
                    <Card className="h-fit">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <BookOpen className="size-5 text-indigo-600" />
                                Add tutorial
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={createTutorial}
                                className="space-y-4"
                            >
                                <TutorialFields
                                    form={createForm}
                                    idPrefix="create-tutorial"
                                    pageOptions={pageOptions}
                                />
                                <Button
                                    type="submit"
                                    disabled={createForm.processing}
                                    className="w-full bg-indigo-600 text-white hover:bg-indigo-700"
                                >
                                    {createForm.processing
                                        ? 'Adding...'
                                        : 'Add tutorial'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>
                                Existing tutorials ({tutorials.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="space-y-3">
                                {tutorials.map((tutorial) => (
                                    <div
                                        key={tutorial.id}
                                        className="flex flex-col gap-4 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
                                    >
                                        <div className="min-w-0">
                                            <div className="font-medium text-slate-950 dark:text-white">
                                                {tutorial.name}
                                            </div>
                                            {!tutorial.route_name && (
                                                <p className="mt-1 text-xs font-medium text-amber-600">
                                                    Edit this legacy record to
                                                    assign an application page.
                                                </p>
                                            )}
                                            <a
                                                href={tutorial.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="mt-1 flex items-center gap-1 truncate text-sm text-indigo-600 hover:underline"
                                            >
                                                <span className="truncate">
                                                    {tutorial.url}
                                                </span>
                                                <ExternalLink className="size-3.5 shrink-0" />
                                            </a>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                title={`Edit ${tutorial.name}`}
                                                aria-label={`Edit ${tutorial.name}`}
                                                onClick={() =>
                                                    openEditDialog(tutorial)
                                                }
                                            >
                                                <Pencil className="size-4" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="destructive"
                                                size="icon"
                                                title={`Delete ${tutorial.name}`}
                                                aria-label={`Delete ${tutorial.name}`}
                                                onClick={() =>
                                                    deleteTutorial(tutorial)
                                                }
                                            >
                                                <Trash2 className="size-4" />
                                            </Button>
                                        </div>
                                    </div>
                                ))}

                                {tutorials.length === 0 && (
                                    <div className="rounded-xl border border-dashed border-slate-300 px-4 py-12 text-center text-sm text-slate-500 dark:border-slate-700">
                                        No tutorials configured yet. Add the
                                        first link using the form.
                                    </div>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <Dialog
                open={editingTutorial !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setEditingTutorial(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Edit tutorial</DialogTitle>
                        <DialogDescription>
                            Change the application page or its tutorial link.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={updateTutorial} className="space-y-4">
                        <TutorialFields
                            form={editForm}
                            idPrefix="edit-tutorial"
                            pageOptions={pageOptions}
                        />
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditingTutorial(null)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={editForm.processing}
                                className="bg-indigo-600 text-white hover:bg-indigo-700"
                            >
                                {editForm.processing
                                    ? 'Saving...'
                                    : 'Save changes'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function TutorialFields({
    form,
    idPrefix,
    pageOptions,
}: {
    form: ReturnType<typeof useForm<TutorialForm>>;
    idPrefix: string;
    pageOptions: Array<{ route_name: string; label: string }>;
}) {
    return (
        <>
            <div className="space-y-2">
                <Label htmlFor={`${idPrefix}-route-name`}>
                    Application page
                </Label>
                <select
                    id={`${idPrefix}-route-name`}
                    value={form.data.route_name}
                    onChange={(event) =>
                        form.setData('route_name', event.target.value)
                    }
                    className="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                    required
                >
                    <option value="">Select a page</option>
                    {pageOptions.map((page) => (
                        <option key={page.route_name} value={page.route_name}>
                            {page.label}
                        </option>
                    ))}
                </select>
                <InputError message={form.errors.route_name} />
            </div>
            <div className="space-y-2">
                <Label htmlFor={`${idPrefix}-url`}>Link</Label>
                <Input
                    id={`${idPrefix}-url`}
                    type="url"
                    value={form.data.url}
                    onChange={(event) =>
                        form.setData('url', event.target.value)
                    }
                    placeholder="https://example.com/tutorial"
                    maxLength={2048}
                    required
                />
                <InputError message={form.errors.url} />
                <p className="text-xs text-slate-500">
                    Any HTTP or HTTPS website is supported.
                </p>
            </div>
        </>
    );
}
