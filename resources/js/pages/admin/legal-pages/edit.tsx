import { Head, useForm } from '@inertiajs/react';
import { ExternalLink, Save } from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import LegalContentEditor from '@/components/legal-content-editor';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime } from '@/lib/utils';

type Props = {
    legalPage: {
        key: 'terms' | 'privacy';
        title: string;
        content: string;
        updated_at: string | null;
        editor: { id: number; name: string } | null;
        public_url: string;
    };
};

export default function EditLegalPage({ legalPage }: Props) {
    const form = useForm({ content: legalPage.content });
    const endpoint =
        legalPage.key === 'terms'
            ? '/admin/terms-and-conditions'
            : '/admin/privacy-policy';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(endpoint, { preserveScroll: true });
    };

    return (
        <>
            <Head title={`Edit ${legalPage.title}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <Heading
                        title={`Edit ${legalPage.title}`}
                        description="Changes are sanitized and published to the public website immediately."
                    />
                    <Button variant="outline" asChild>
                        <a
                            href={legalPage.public_url}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <ExternalLink className="size-4" />
                            View public page
                        </a>
                    </Button>
                </div>

                <Card className="border-slate-200 bg-white shadow-sm">
                    <CardHeader>
                        <CardTitle>{legalPage.title} content</CardTitle>
                        <p className="text-sm text-slate-500">
                            Last updated{' '}
                            {legalPage.updated_at
                                ? formatDateTime(legalPage.updated_at)
                                : '—'}
                            {legalPage.editor
                                ? ` by ${legalPage.editor.name}`
                                : ''}
                        </p>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <LegalContentEditor
                                data={form.data.content}
                                onChange={(content) =>
                                    form.setData('content', content)
                                }
                            />
                            <InputError message={form.errors.content} />
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="bg-indigo-600 text-white hover:bg-indigo-700"
                                >
                                    <Save className="size-4" />
                                    {form.processing
                                        ? 'Publishing…'
                                        : 'Save and publish'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
