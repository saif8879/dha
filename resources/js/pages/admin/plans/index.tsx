import { Head, router, useForm } from '@inertiajs/react';
import { Edit, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Plan } from '@/types';

type Props = {
    plans: Plan[];
};

type FormShape = {
    name: string;
    level: string;
    price: string;
    currency: string;
    monthly_credits: string;
    daily_customer_limit: string;
    daily_ai_message_limit_per_customer: string;
    whatsapp_session_limit: string;
    is_active: '1' | '0';
    entitlements: {
        auto_reply: boolean;
        ai_text_generation: boolean;
        ai_image_generation: boolean;
        facebook_ad_automation: boolean;
    };
    features_text: string;
};

const initialForm: FormShape = {
    name: '',
    level: '1',
    price: '0.00',
    currency: 'USD',
    monthly_credits: '0',
    daily_customer_limit: '0',
    daily_ai_message_limit_per_customer: '0',
    whatsapp_session_limit: '0',
    is_active: '1',
    entitlements: {
        auto_reply: true,
        ai_text_generation: true,
        ai_image_generation: true,
        facebook_ad_automation: false,
    },
    features_text: '',
};

export default function AdminPlansPage({ plans }: Props) {
    const [editingPlan, setEditingPlan] = useState<Plan | null>(null);
    const createForm = useForm<FormShape>(initialForm);
    const editForm = useForm<FormShape>(initialForm);

    const openEditDialog = (plan: Plan) => {
        setEditingPlan(plan);
        editForm.setData({
            name: plan.name,
            level: String(plan.level),
            price: plan.price,
            currency: plan.currency,
            monthly_credits: String(plan.monthly_credits),
            daily_customer_limit: String(plan.daily_customer_limit),
            daily_ai_message_limit_per_customer: String(
                plan.daily_ai_message_limit_per_customer,
            ),
            whatsapp_session_limit: String(plan.whatsapp_session_limit),
            is_active: plan.is_active ? '1' : '0',
            entitlements: {
                auto_reply: plan.entitlements?.auto_reply ?? true,
                ai_text_generation:
                    plan.entitlements?.ai_text_generation ?? true,
                ai_image_generation:
                    plan.entitlements?.ai_image_generation ?? true,
                facebook_ad_automation:
                    plan.entitlements?.facebook_ad_automation ?? false,
            },
            features_text: (plan.features ?? []).join('\n'),
        });
        editForm.clearErrors();
    };

    const activeCount = useMemo(
        () => plans.filter((plan) => plan.is_active).length,
        [plans],
    );

    const createPlan = (e: FormEvent) => {
        e.preventDefault();
        createForm.post('/admin/plans', {
            onSuccess: () => {
                createForm.setData(initialForm);
                createForm.clearErrors();
            },
        });
    };

    const updatePlan = (e: FormEvent) => {
        e.preventDefault();

        if (!editingPlan) {
            return;
        }

        editForm.put(`/admin/plans/${editingPlan.id}`, {
            onSuccess: () => setEditingPlan(null),
        });
    };

    const deletePlan = (plan: Plan) => {
        if (confirm(`Are you sure you want to delete ${plan.name}?`)) {
            router.delete(`/admin/plans/${plan.id}`);
        }
    };

    return (
        <>
            <Head title="Plans" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <Heading
                    title="Plan management"
                    description="Control pricing, WhatsApp quotas, and feature bundles that can be assigned to standard users."
                />

                <div className="grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
                    <Card className="border-border bg-white shadow-sm">
                        <CardHeader>
                            <CardTitle className="text-foreground">
                                Create plan
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={createPlan} className="space-y-4">
                                <PlanFields form={createForm} />
                                <Button
                                    type="submit"
                                    disabled={createForm.processing}
                                    className="bg-indigo-600 text-white shadow-lg shadow-indigo-500/20 hover:bg-indigo-700"
                                >
                                    Create plan
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <Card className="border-border bg-white shadow-sm">
                        <CardHeader>
                            <CardTitle className="text-foreground">
                                Existing plans
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="mb-4 rounded-md border border-border bg-muted/30 p-4 text-sm text-muted-foreground">
                                {activeCount} active plan
                                {activeCount === 1 ? '' : 's'} configured
                            </div>
                            <div className="space-y-4">
                                {plans.map((plan) => (
                                    <div
                                        key={plan.id}
                                        className="rounded-md border border-border bg-muted/20 p-4 transition-all duration-300 hover:bg-white hover:shadow-sm"
                                    >
                                        <div className="flex items-start justify-between gap-4">
                                            <div>
                                                <div className="flex items-center gap-2 font-medium text-foreground">
                                                    {plan.name}
                                                    <span className="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-medium text-indigo-700">
                                                        Level {plan.level}
                                                    </span>
                                                    <span
                                                        className={`rounded-full px-2 py-0.5 text-[10px] font-medium uppercase ${plan.is_active ? 'bg-primary/20 text-primary' : 'bg-slate-200 text-slate-700'}`}
                                                    >
                                                        {plan.is_active
                                                            ? 'Active'
                                                            : 'Inactive'}
                                                    </span>
                                                </div>
                                                <div className="mt-1 text-sm text-muted-foreground">
                                                    {plan.currency} {plan.price}{' '}
                                                    · {plan.monthly_credits}{' '}
                                                    credits/month ·{' '}
                                                    {plan.daily_customer_limit}{' '}
                                                    customers/day ·{' '}
                                                    {plan.daily_ai_message_limit_per_customer ===
                                                    0
                                                        ? 'unlimited AI messages/customer'
                                                        : `${plan.daily_ai_message_limit_per_customer} AI messages/customer/day`}{' '}
                                                    ·{' '}
                                                    {
                                                        plan.whatsapp_session_limit
                                                    }{' '}
                                                    sessions
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    onClick={() =>
                                                        openEditDialog(plan)
                                                    }
                                                    className="border-border hover:bg-primary/10"
                                                >
                                                    <Edit className="h-4 w-4" />
                                                </Button>
                                                <Button
                                                    variant="destructive"
                                                    size="icon"
                                                    onClick={() =>
                                                        deletePlan(plan)
                                                    }
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </Button>
                                            </div>
                                        </div>
                                        <div className="mt-4 flex flex-wrap gap-2">
                                            {[
                                                [
                                                    'Auto Reply',
                                                    plan.entitlements
                                                        ?.auto_reply,
                                                ],
                                                [
                                                    'AI Auto Generate',
                                                    plan.entitlements
                                                        ?.ai_text_generation,
                                                ],
                                                [
                                                    'AI Image Generate',
                                                    plan.entitlements
                                                        ?.ai_image_generation,
                                                ],
                                            ].map(([label, enabled]) => (
                                                <span
                                                    key={String(label)}
                                                    className={`rounded-full px-3 py-1 text-xs font-medium ${enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}`}
                                                >
                                                    {enabled ? '✓' : 'Locked'}{' '}
                                                    {String(label)}
                                                </span>
                                            ))}
                                            {(plan.features ?? []).length >
                                            0 ? (
                                                plan.features.map((feature) => (
                                                    <span
                                                        key={feature}
                                                        className="rounded-full bg-primary/10 px-3 py-1 text-xs font-medium text-primary ring-1 ring-primary/10"
                                                    >
                                                        {feature}
                                                    </span>
                                                ))
                                            ) : (
                                                <span className="text-sm text-muted-foreground">
                                                    No plan features listed.
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <Dialog
                open={!!editingPlan}
                onOpenChange={(open) => !open && setEditingPlan(null)}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-[520px]">
                    <DialogHeader>
                        <DialogTitle>Edit plan</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={updatePlan} className="space-y-4">
                        <PlanFields form={editForm} />
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditingPlan(null)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={editForm.processing}
                                className="bg-indigo-600 text-white shadow-lg shadow-indigo-500/20 hover:bg-indigo-700"
                            >
                                Save changes
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function PlanFields({ form }: { form: ReturnType<typeof useForm<FormShape>> }) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="name">Plan name</Label>
                <Input
                    id="name"
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                    className="border-border bg-white focus-visible:border-primary focus-visible:ring-primary/30"
                />
                <InputError message={form.errors.name} />
            </div>
            <div className="grid gap-4 md:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="level">Plan level</Label>
                    <Input
                        id="level"
                        type="number"
                        min="1"
                        value={form.data.level}
                        onChange={(e) => form.setData('level', e.target.value)}
                    />
                    <InputError message={form.errors.level} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="monthly_credits">Monthly credits</Label>
                    <Input
                        id="monthly_credits"
                        type="number"
                        min="0"
                        value={form.data.monthly_credits}
                        onChange={(e) =>
                            form.setData('monthly_credits', e.target.value)
                        }
                    />
                    <InputError message={form.errors.monthly_credits} />
                </div>
            </div>
            <div className="grid gap-4 md:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="price">Price</Label>
                    <Input
                        id="price"
                        type="number"
                        min="0"
                        step="0.01"
                        value={form.data.price}
                        onChange={(e) => form.setData('price', e.target.value)}
                        className="border-border bg-white focus-visible:border-primary focus-visible:ring-primary/30"
                    />
                    <InputError message={form.errors.price} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="currency">Currency</Label>
                    <Input
                        id="currency"
                        maxLength={3}
                        value={form.data.currency}
                        onChange={(e) =>
                            form.setData(
                                'currency',
                                e.target.value.toUpperCase(),
                            )
                        }
                        className="border-border bg-white uppercase focus-visible:border-primary focus-visible:ring-primary/30"
                    />
                    <InputError message={form.errors.currency} />
                </div>
            </div>
            <div className="grid gap-3 rounded-lg border border-border p-4">
                <Label>Included AI features</Label>
                {[
                    ['auto_reply', 'Allow automatic WhatsApp replies'],
                    ['ai_text_generation', 'Allow AI text/content generation'],
                    ['ai_image_generation', 'Allow AI image generation'],
                    [
                        'facebook_ad_automation',
                        'Allow auto Facebook ad posting after Page connection',
                    ],
                ].map(([key, label]) => (
                    <label
                        key={key}
                        className="flex items-center gap-3 text-sm"
                    >
                        <Checkbox
                            checked={
                                form.data.entitlements[
                                    key as keyof FormShape['entitlements']
                                ]
                            }
                            onCheckedChange={(checked) =>
                                form.setData('entitlements', {
                                    ...form.data.entitlements,
                                    [key]: checked === true,
                                })
                            }
                        />
                        {label}
                    </label>
                ))}
            </div>
            <div className="grid gap-4 md:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="daily_customer_limit">
                        Customer connection limit / day
                    </Label>
                    <Input
                        id="daily_customer_limit"
                        type="number"
                        min="0"
                        value={form.data.daily_customer_limit}
                        onChange={(e) =>
                            form.setData('daily_customer_limit', e.target.value)
                        }
                        className="border-border bg-white focus-visible:border-primary focus-visible:ring-primary/30"
                    />
                    <InputError message={form.errors.daily_customer_limit} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="daily_ai_message_limit_per_customer">
                        AI message limit per customer / day
                    </Label>
                    <Input
                        id="daily_ai_message_limit_per_customer"
                        type="number"
                        min="0"
                        value={form.data.daily_ai_message_limit_per_customer}
                        onChange={(e) =>
                            form.setData(
                                'daily_ai_message_limit_per_customer',
                                e.target.value,
                            )
                        }
                        className="border-border bg-white focus-visible:border-primary focus-visible:ring-primary/30"
                    />
                    <div className="text-xs text-muted-foreground">
                        Enter 0 for unlimited AI messages.
                    </div>
                    <InputError
                        message={
                            form.errors.daily_ai_message_limit_per_customer
                        }
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="whatsapp_session_limit">
                        WhatsApp session limit
                    </Label>
                    <Input
                        id="whatsapp_session_limit"
                        type="number"
                        min="0"
                        value={form.data.whatsapp_session_limit}
                        onChange={(e) =>
                            form.setData(
                                'whatsapp_session_limit',
                                e.target.value,
                            )
                        }
                        className="border-border bg-white focus-visible:border-primary focus-visible:ring-primary/30"
                    />
                    <InputError message={form.errors.whatsapp_session_limit} />
                </div>
            </div>
            <div className="grid gap-2">
                <Label htmlFor="is_active">Plan availability</Label>
                <label className="flex items-center gap-3 rounded-lg border border-border p-3 text-sm">
                    <Checkbox
                        id="is_active"
                        checked={form.data.is_active === '1'}
                        onCheckedChange={(checked) =>
                            form.setData(
                                'is_active',
                                checked === true ? '1' : '0',
                            )
                        }
                    />
                    <span>
                        {form.data.is_active === '1'
                            ? 'Active and available for purchase'
                            : 'Visible as Coming soon'}
                    </span>
                </label>
                <InputError message={form.errors.is_active} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="features_text">Features (one per line)</Label>
                <Textarea
                    id="features_text"
                    value={form.data.features_text}
                    onChange={(e) =>
                        form.setData('features_text', e.target.value)
                    }
                    className="min-h-32 border-border bg-white focus-visible:border-primary focus-visible:ring-primary/30"
                />
                <InputError message={form.errors.features_text} />
            </div>
        </>
    );
}
